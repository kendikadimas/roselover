<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Payment;
use App\Models\WebhookEvent;
use App\Services\Shop\OrderStatus;
use App\Services\WooCommerce\Dto\Order as WooOrder;
use App\Services\WooCommerce\WooCommerceClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Pekerjaan berat webhook di antrean. Event sudah diverifikasi dan dicatat unik oleh controller;
 * perubahan status sendiri juga idempoten, jadi job aman diulang.
 */
class ProcessWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public function __construct(public readonly int $eventId) {}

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

        match ($event->provider) {
            'xendit' => $this->xendit($event, $status),
            'woocommerce' => $this->wooOrder($event, $status, $woo),
            default => null,
        };

        $event->update(['processed_at' => now()]);
    }

    private function xendit(WebhookEvent $event, OrderStatus $status): void
    {
        $data = $event->payload['data'] ?? [];
        $payment = Payment::where('provider', 'xendit')->where('provider_ref', $data['payment_session_id'] ?? '')->first();
        if (! $payment) {
            Log::warning('Webhook Xendit untuk sesi tak dikenal', ['event' => $event->event_id]);

            return;
        }

        if ($event->topic === 'payment_session.expired') {
            if ($payment->status === 'pending') {
                $payment->update(['status' => 'expired']);
            }
        } elseif ($event->topic === 'payment_session.completed') {
            if (abs((float) ($data['amount'] ?? 0) - $payment->amount) > 0.001 || ($data['currency'] ?? '') !== $payment->currency) {
                Log::error('Jumlah/mata uang webhook Xendit tidak cocok', ['payment' => $payment->id]);
                $payment->order->update(['needs_attention' => true]);

                return;
            }
            $status->markPaid($payment, $data['payment_id'] ?? null);
        }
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
