<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Support\Seo;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PayPal Orders v2, alur redirect: buat order, pembeli menyetujui di PayPal, server menarik dana.
 * Belum diuji pada sandbox asli, lihat docs/GATEWAY-PERORANGAN.md.
 *
 * @see https://developer.paypal.com/api/orders/v2/orders-create
 */
class PayPalGateway implements CapturesPayment, PaymentGateway
{
    public function key(): string
    {
        return 'paypal';
    }

    public function title(): string
    {
        return 'PayPal';
    }

    public function configured(): bool
    {
        // Tanpa webhook id tidak ada jalur cadangan bila pembeli tidak kembali, jadi wajib juga.
        return $this->setting('client_id') !== '' && $this->setting('client_secret') !== '' && $this->setting('webhook_id') !== '';
    }

    /** PayPal tidak mendukung IDR. */
    public function chargeCurrency(): string
    {
        return 'USD';
    }

    public function start(Order $order): PaymentSession
    {
        if (! $this->configured()) {
            throw new PaymentException(__('checkout.payment_unavailable'));
        }

        $page = Seo::url("pesanan/$order->uuid", $order->locale);
        $response = $this->send(fn () => $this->api()
            // Unik per percobaan; PayPal memakainya untuk idempotensi.
            ->withHeaders(['PayPal-Request-Id' => $order->uuid.'-'.($order->payments()->count() + 1)])
            ->post('/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $order->uuid,
                    'custom_id' => $order->uuid,
                    'description' => 'Roselover #'.$order->number,
                    'amount' => ['currency_code' => $order->currency, 'value' => number_format($order->total, 2, '.', '')],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'return_url' => "$page/kembali",
                    'cancel_url' => $page,
                ]]],
            ]));

        $links = array_column((array) $response->json('links'), 'href', 'rel');
        $approve = $links['payer-action'] ?? $links['approve'] ?? null;
        if ($response->failed() || ! $response->json('id') || ! $approve) {
            $this->fail('buat order', $response);
        }

        // PayPal tidak diberi batas waktu; kita sendiri berhenti menarik dana setelah reservasi habis.
        return new PaymentSession($approve, (string) $response->json('id'), $order->created_at->addMinutes((int) config('shop.reservation_minutes')));
    }

    public function capture(Payment $payment): ?PaymentEvent
    {
        $response = $this->send(fn () => $this->api()
            ->withHeaders(['PayPal-Request-Id' => "capture-$payment->provider_ref"])
            ->withBody('{}', 'application/json')
            ->post('/v2/checkout/orders/'.rawurlencode($payment->provider_ref).'/capture'));

        if ($response->failed()) {
            // Sudah pernah ditarik: hasilnya datang lewat webhook.
            if ($response->json('details.0.issue') === 'ORDER_ALREADY_CAPTURED') {
                return null;
            }
            $this->fail('capture', $response);
        }

        $capture = (array) $response->json('purchase_units.0.payments.captures.0');
        $status = match ($capture['status'] ?? '') {
            'COMPLETED' => PaymentStatus::Paid,
            'DECLINED', 'FAILED' => PaymentStatus::Failed,
            default => null,
        };

        return $status === null ? null : $this->captureEvent(
            $status === PaymentStatus::Paid ? 'PAYMENT.CAPTURE.COMPLETED' : 'PAYMENT.CAPTURE.DECLINED',
            $status, $payment->provider_ref, $capture,
        );
    }

    public function parseWebhook(Request $request): ?PaymentEvent
    {
        $body = (string) $request->getContent();
        $event = $this->verify($request, $body);

        $type = (string) ($event['event_type'] ?? '');
        $status = match ($type) {
            'PAYMENT.CAPTURE.COMPLETED' => PaymentStatus::Paid,
            // Dokumentasi menyebut dua nama untuk penolakan.
            'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED' => PaymentStatus::Failed,
            default => null,
        };
        if ($status === null) {
            // ponytail: refund/reversal belum ditangani otomatis; admin mengurusnya di WooCommerce.
            return null;
        }

        $resource = (array) ($event['resource'] ?? []);
        $orderId = (string) data_get($resource, 'supplementary_data.related_ids.order_id');
        if ($orderId === '') {
            Log::warning('Webhook PayPal tanpa order_id', ['type' => $type, 'capture' => $resource['id'] ?? null]);

            return null;
        }

        return $this->captureEvent($type, $status, $orderId, $resource);
    }

    /** @param  array<string, mixed>  $capture */
    private function captureEvent(string $type, PaymentStatus $status, string $orderId, array $capture): PaymentEvent
    {
        $uuid = (string) ($capture['custom_id'] ?? '');
        $value = data_get($capture, 'amount.value');

        return new PaymentEvent(
            type: $type,
            externalId: $orderId,
            status: $status,
            orderUuid: Str::isUuid($uuid) ? $uuid : null,
            amount: is_numeric($value) ? (float) $value : null,
            currency: data_get($capture, 'amount.currency_code'),
            captureRef: $capture['id'] ?? null,
        );
    }

    /**
     * Verifikasi lewat API resmi. `webhook_event` disisipkan mentah, persis seperti diterima.
     *
     * @see https://developer.paypal.com/api/webhooks/v1/verify-webhook-signature-post
     *
     * @return array<string, mixed> event yang sudah terverifikasi
     */
    private function verify(Request $request, string $body): array
    {
        $fields = [
            'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
            'cert_url' => $request->header('PAYPAL-CERT-URL'),
            'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
            'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
            'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
            'webhook_id' => $this->setting('webhook_id'),
        ];
        // Tanpa header lengkap tidak perlu memanggil PayPal sama sekali.
        if (! $this->configured() || in_array(null, $fields, true) || in_array('', $fields, true)) {
            throw InvalidWebhookException::unverified();
        }
        $event = json_decode($body, true);
        if (! is_array($event)) {
            throw InvalidWebhookException::malformed();
        }

        try {
            $response = $this->api()
                ->withBody(substr((string) json_encode($fields, JSON_UNESCAPED_SLASHES), 0, -1).',"webhook_event":'.$body.'}', 'application/json')
                ->post('/v1/notifications/verify-webhook-signature');
        } catch (ConnectionException|PaymentException $e) {
            report($e);
            throw InvalidWebhookException::unavailable();
        }
        if ($response->failed()) {
            throw InvalidWebhookException::unavailable();
        }
        if ($response->json('verification_status') !== 'SUCCESS') {
            throw InvalidWebhookException::unverified();
        }

        return $event;
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())->withToken($this->token())->acceptJson()->timeout(20);
    }

    private function token(): string
    {
        $key = 'paypal.token.'.md5($this->baseUrl().$this->setting('client_id'));
        if ($cached = Cache::get($key)) {
            return (string) $cached;
        }

        $response = $this->send(fn () => Http::asForm()->acceptJson()->timeout(20)
            ->withBasicAuth($this->setting('client_id'), $this->setting('client_secret'))
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']));
        if ($response->failed() || ! $response->json('access_token')) {
            $this->fail('token', $response);
        }
        Cache::put($key, $response->json('access_token'), max(60, (int) $response->json('expires_in') - 60));

        return (string) $response->json('access_token');
    }

    /** @param  callable(): Response  $call */
    private function send(callable $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException $e) {
            report($e);
            throw new PaymentException(__('checkout.payment_failed'));
        }
    }

    private function fail(string $step, Response $response): never
    {
        report(new PaymentException("PayPal $step HTTP ".$response->status().': '.$response->json('name').' '.$response->json('details.0.issue')));
        throw new PaymentException(__('checkout.payment_failed'));
    }

    private function baseUrl(): string
    {
        return $this->setting('mode') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private function setting(string $name): string
    {
        return (string) config("services.paypal.$name");
    }
}
