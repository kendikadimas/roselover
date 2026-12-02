<?php

namespace App\Services\Shop;

use App\Models\Order;
use App\Models\Payment;
use App\Notifications\OrderStatusNotification;
use App\Services\WooCommerce\WooCommerceClient;
use Illuminate\Support\Facades\DB;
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

    /** Ubah status atas inisiatif Laravel: tulis ke WooCommerce dulu, lalu mirror. */
    public function change(Order $order, string $status): void
    {
        $this->woo->put("orders/$order->wc_order_id", ['status' => $status]);
        $this->apply($order, $status);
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
