<?php

namespace App\Services\Shop;

use App\Models\Order;
use App\Models\Payment;
use App\Notifications\OrderStatusNotification;
use App\Services\Payments\PaymentEvent;
use App\Services\Payments\PaymentStatus;
use App\Services\WooCommerce\Dto\Order as WooOrder;
use App\Services\WooCommerce\WooCommerceClient;
use App\Services\WooCommerce\WooCommerceException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/** Satu pintu untuk perubahan status pesanan: pembayaran, webhook WooCommerce, dan admin. */
class OrderStatus
{
    public function __construct(private readonly WooCommerceClient $woo) {}

    /**
     * Idempoten: baris pesanan dikunci dan hanya pesanan yang belum dibayar yang berpindah.
     * Bila WooCommerce gagal, transaksi dibatalkan sehingga bisa diulang.
     */
    public function markPaid(Payment $payment, ?string $captureRef = null): void
    {
        $order = DB::transaction(function () use ($payment, $captureRef): ?Order {
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            // Pembayaran yang sama dilaporkan lagi (mis. lewat jalur lain): tidak ada yang berubah.
            if (Payment::whereKey($payment->id)->value('status') === 'paid') {
                return null;
            }
            $alreadyPaid = $order->paid_at !== null;
            $payment->update(['status' => 'paid', 'capture_ref' => $captureRef]);

            if (! in_array($order->status, ['pending', 'failed'], true)) {
                // Dibayar setelah dibatalkan, atau dibayar dua kali: admin yang memutuskan.
                if ($alreadyPaid || ! in_array($order->status, ['processing', 'completed'], true)) {
                    $order->update(['needs_attention' => true]);
                }

                return null;
            }

            // processing di WooCommerce juga mengurangi stok dan mengisi date_paid.
            $this->woo->put("orders/$order->wc_order_id", [
                'status' => 'processing',
                'transaction_id' => $captureRef ?? $payment->provider_ref,
            ]);
            $order->update(['status' => 'processing', 'paid_at' => now()]);

            return $order;
        });

        if ($order !== null) {
            $this->notify($order, 'paid');
        }
    }

    /**
     * Terapkan kejadian dari penyedia. Hanya pembayaran milik gateway pengirim yang bisa tersentuh.
     */
    public function applyPayment(string $gateway, PaymentEvent $event): void
    {
        $payment = Payment::where('gateway', $gateway)->where('provider_ref', $event->externalId)->first();
        if (! $payment) {
            Log::warning('Kejadian pembayaran untuk id tak dikenal', ['gateway' => $gateway, 'id' => $event->externalId]);

            return;
        }

        $order = $payment->order;
        if ($order->payment_method !== $gateway || ($event->orderUuid !== null && $event->orderUuid !== $order->uuid)) {
            $this->flag($order, 'Kejadian pembayaran tidak cocok dengan pesanan', $payment);

            return;
        }

        if ($event->status !== PaymentStatus::Paid) {
            if ($payment->status === 'pending') {
                $payment->update(['status' => $event->status->value]);
            }

            return;
        }

        if ($event->amount === null || abs($event->amount - $payment->amount) > 0.001 || $event->currency !== $payment->currency) {
            $this->flag($order, 'Jumlah/mata uang pembayaran tidak cocok', $payment);

            return;
        }

        $this->markPaid($payment, $event->captureRef);
    }

    private function flag(Order $order, string $reason, Payment $payment): void
    {
        Log::error($reason, ['payment' => $payment->id]);
        $order->update(['needs_attention' => true]);
    }

    /** Ubah status atas inisiatif Laravel: tulis ke WooCommerce dulu, lalu mirror. */
    public function change(Order $order, string $status): void
    {
        $this->woo->put("orders/$order->wc_order_id", ['status' => $status]);
        $this->apply($order, $status);
    }

    /**
     * Catat resi manual: pesanan selesai di WooCommerce dan mirror, pembeli dikabari.
     * Data yang sama diulang = tidak ada perubahan. False = status pesanan tidak bisa dikirim.
     *
     * @throws WooCommerceException
     */
    public function ship(Order $order, string $courier, string $tracking, string $pickupDate): bool
    {
        if (! in_array($order->status, ['processing', 'completed'], true)) {
            return false;
        }
        // Mirror bisa tertinggal (mis. dibatalkan di wp-admin): tanya WooCommerce dulu.
        $this->apply($order, WooOrder::fromArray($this->woo->get("orders/$order->wc_order_id"))->status);

        $ok = true;
        $changed = DB::transaction(function () use ($order, $courier, $tracking, $pickupDate, &$ok): ?Order {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($order->status, ['processing', 'completed'], true)) {
                $ok = false;

                return null;
            }
            if ($order->status === 'completed' && $order->shipping_courier === $courier
                && $order->tracking_number === $tracking && $order->pickup_date?->toDateString() === $pickupDate) {
                return null;
            }

            $this->woo->put("orders/$order->wc_order_id", [
                'status' => 'completed',
                'meta_data' => [
                    ['key' => '_tracking_courier', 'value' => $courier],
                    ['key' => '_tracking_number', 'value' => $tracking],
                    ['key' => '_pickup_date', 'value' => $pickupDate],
                ],
            ]);
            $order->update(['status' => 'completed', 'shipping_courier' => $courier, 'tracking_number' => $tracking, 'pickup_date' => $pickupDate]);

            return $order;
        });

        if ($changed !== null) {
            $this->notify($changed, 'shipped');
        }

        return $ok;
    }

    /** Terapkan status dari WooCommerce (atau yang baru saja ditulis admin) ke mirror. */
    public function apply(Order $order, string $status): void
    {
        DB::transaction(function () use ($order, $status) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === $status || $status === 'checkout-draft') {
                return;
            }
            $order->update([
                'status' => $status,
                'paid_at' => $order->paid_at ?? (in_array($status, ['processing', 'completed'], true) ? now() : null),
            ]);
        });
    }

    public function notify(Order $order, string $event): void
    {
        Notification::route('mail', $order->email)->notify((new OrderStatusNotification($order, $event))->locale($order->locale));
    }
}
