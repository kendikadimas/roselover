<?php

namespace App\Http\Controllers\Webhooks;

use App\Jobs\ProcessWebhook;
use App\Models\WebhookEvent;
use App\Services\WooCommerce\Catalog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WooCommerceWebhookController
{
    public function __invoke(Request $request, Catalog $catalog): Response
    {
        // Ping saat webhook dibuat: "webhook_id=N" tanpa signature. Tidak diproses.
        if (! $request->hasHeader('X-WC-Webhook-Signature') && $request->has('webhook_id')) {
            return response('pong');
        }

        $secret = (string) config('shop.woocommerce.webhook_secret');
        $expected = base64_encode(hash_hmac('sha256', $request->getContent(), $secret, true));
        abort_if($secret === '' || ! hash_equals($expected, (string) $request->header('X-WC-Webhook-Signature')), 401);

        $topic = (string) $request->header('X-WC-Webhook-Topic');
        $delivery = (string) $request->header('X-WC-Webhook-Delivery-ID');
        abort_if($delivery === '', 400);

        $event = WebhookEvent::record('woocommerce', $delivery, $topic, $request->json()->all());
        if ($event === null) {
            return response('duplicate');
        }

        if (str_starts_with($topic, 'order.')) {
            ProcessWebhook::dispatch($event->id);

            return response('queued');
        }
        if (str_starts_with($topic, 'product.')) {
            $catalog->flush();
        }
        $event->update(['processed_at' => now()]);

        return response('ok');
    }
}
