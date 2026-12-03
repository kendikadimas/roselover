<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\WebhookEvent;
use App\Services\Payments\PaymentEvent;
use App\Services\Shop\OrderStatus;
use App\Services\WooCommerce\Dto\Order as WooOrder;
use App\Services\WooCommerce\WooCommerceClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Pekerjaan berat webhook di antrean. Event sudah diverifikasi dan dicatat unik oleh controller;
 * perubahan status sendiri juga idempoten, jadi job aman diulang.
 */
class ProcessWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public function __construct(public readonly int $eventId) {}

    /**
     * Terima kejadian pembayaran yang sudah terverifikasi. Dedupe per gateway + jenis + id eksternal.
     * Catat dan antrekan dalam satu transaksi: gagal salah satu = penyedia akan mengirim ulang.
     */
    public static function accept(string $gateway, PaymentEvent $event): void
    {
        DB::transaction(function () use ($gateway, $event) {
            $record = WebhookEvent::record($gateway, "$event->type:$event->externalId", $event->type, $event->toArray());
            if ($record) {
                self::dispatch($record->id);
            }
        });
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120, 600, 1800, 3600];
    }

    public function handle(OrderStatus $status, WooCommerceClient $woo): void
    {
        $event = WebhookEvent::findOrFail($this->eventId);
        if ($event->processed_at !== null) {
            return;
        }

        if ($event->provider === 'woocommerce') {
            $this->wooOrder($event, $status, $woo);
        } else {
            // Selain WooCommerce, provider = kunci gateway pembayaran.
            $status->applyPayment($event->provider, PaymentEvent::fromArray($event->payload));
        }

        $event->update(['processed_at' => now()]);
    }

    /** Status diambil ulang dari WooCommerce, sehingga urutan kedatangan webhook tidak berpengaruh. */
    private function wooOrder(WebhookEvent $event, OrderStatus $status, WooCommerceClient $woo): void
    {
        $order = Order::where('wc_order_id', $event->payload['id'] ?? 0)->first();
        if ($order) {
            $status->apply($order, WooOrder::fromArray($woo->get("orders/$order->wc_order_id"))->status);
        }
    }
}
