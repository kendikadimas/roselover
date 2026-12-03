<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Notifications\OrderStatusNotification;
use App\Support\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Semua respons PayPal di sini tiruan; belum pernah diuji pada sandbox asli. */
class PayPalGatewayTest extends TestCase
{
    use FakesWooCommerce, MakesOrders, RefreshDatabase;

    private const API = 'https://api-m.sandbox.paypal.com';

    private string $linkRel = 'payer-action';

    private string $verification = 'SUCCESS';

    private int $verifyStatus = 200;

    private string $capturedValue = '';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'shop.payments.enabled' => ['xendit', 'paypal'],
            'services.paypal.client_id' => 'cid', 'services.paypal.client_secret' => 'sec',
            'services.paypal.webhook_id' => 'WH-1', 'services.paypal.mode' => 'sandbox',
        ]);
        $this->fakeWooCommerce();
        Notification::fake();
        Http::fake([
            self::API.'/v1/oauth2/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            self::API.'/v2/checkout/orders' => fn () => Http::response([
                'id' => 'PP-1', 'status' => 'PAYER_ACTION_REQUIRED',
                'links' => [['rel' => 'self', 'href' => self::API.'/x'], ['rel' => $this->linkRel, 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=PP-1']],
            ], 201),
            self::API.'/v2/checkout/orders/PP-1/capture' => fn () => Http::response([
                'id' => 'PP-1', 'status' => 'COMPLETED',
                'purchase_units' => [['payments' => ['captures' => [[
                    'id' => 'CAP-1', 'status' => 'COMPLETED', 'custom_id' => Order::sole()->uuid,
                    'amount' => ['currency_code' => 'USD', 'value' => $this->capturedValue ?: number_format(Order::sole()->total, 2, '.', '')],
                ]]]]],
            ], 201),
            self::API.'/v1/notifications/verify-webhook-signature' => fn () => Http::response(['verification_status' => $this->verification], $this->verifyStatus),
        ]);
    }

    private function checkout(): TestResponse
    {
        $this->post('/keranjang', ['product_id' => 11, 'variation_id' => 0, 'quantity' => 1]);

        return $this->post('/checkout', [
            'email' => 'buyer@example.com', 'phone' => '+6581111111', 'first_name' => 'Uji', 'last_name' => 'Coba',
            'line1' => 'Contoh Road 1', 'city' => 'Singapore', 'postcode' => '018956', 'country' => 'SG', 'payment' => 'paypal',
            'expected_total' => app(Currency::class)->convert(89000 + 200000, 'USD'),
        ]);
    }

    private function captures(): int
    {
        return Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/capture'))->count();
    }

    /** @param array<string, string> $headers */
    private function hook(string $body, ?array $headers = null): TestResponse
    {
        $headers ??= [
            'PAYPAL-AUTH-ALGO' => 'SHA256withRSA', 'PAYPAL-CERT-URL' => 'https://api.sandbox.paypal.com/cert', 'PAYPAL-TRANSMISSION-ID' => 't-1',
            'PAYPAL-TRANSMISSION-SIG' => 'sig', 'PAYPAL-TRANSMISSION-TIME' => '2026-12-03T00:00:00Z',
        ];

        return $this->call('POST', '/webhooks/paypal', server: $this->transformHeadersToServerVars([...$headers, 'Content-Type' => 'application/json']), content: $body);
    }

    private function event(string $type, Order $order): string
    {
        // Spasi dan "1.50" sengaja: verifikasi harus meneruskan isi mentah, bukan hasil encode ulang.
        return '{"event_type": "'.$type.'",  "extra": 1.50, "resource": {"id": "CAP-1", "custom_id": "'.$order->uuid.'", '
            .'"amount": {"currency_code": "USD", "value": "'.number_format($order->total, 2, '.', '').'"}, '
            .'"supplementary_data": {"related_ids": {"order_id": "PP-1"}}}}';
    }

    public function test_checkout_creates_a_usd_paypal_order_while_woocommerce_stays_in_idr(): void
    {
        $this->checkout()->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PP-1');

        $order = Order::sole();
        $this->assertSame('USD', $order->currency);
        $this->assertSame(289000, $order->total_idr);
        $wc = $this->wcOrders[$order->wc_order_id];
        $this->assertSame('IDR', $wc['currency']);
        $this->assertContains(['key' => '_charge_currency', 'value' => 'USD'], $wc['meta_data']);
        $this->assertContains(['key' => '_charge_amount', 'value' => (string) $order->total], $wc['meta_data']);
        $this->assertDatabaseHas('payments', ['gateway' => 'paypal', 'provider_ref' => 'PP-1', 'currency' => 'USD']);

        Http::assertSent(fn (Request $r) => $r->url() === self::API.'/v2/checkout/orders'
            && $r->hasHeader('PayPal-Request-Id')
            && $r['intent'] === 'CAPTURE'
            && $r['purchase_units'][0]['custom_id'] === $order->uuid
            && $r['purchase_units'][0]['amount'] === ['currency_code' => 'USD', 'value' => number_format($order->total, 2, '.', '')]
            && str_ends_with($r['payment_source']['paypal']['experience_context']['return_url'], "/pesanan/$order->uuid/kembali"));
    }

    public function test_approve_link_is_accepted_too(): void
    {
        $this->linkRel = 'approve';

        $this->checkout()->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=PP-1');
    }

    public function test_returning_buyer_is_captured_once_and_a_later_webhook_changes_nothing(): void
    {
        $this->checkout();
        $order = Order::sole();

        $this->get("/pesanan/$order->uuid/kembali")->assertRedirect("/pesanan/$order->uuid");
        $this->get("/pesanan/$order->uuid/kembali")->assertRedirect("/pesanan/$order->uuid");
        $this->hook($this->event('PAYMENT.CAPTURE.COMPLETED', $order))->assertOk();

        $this->assertSame('processing', $order->refresh()->status);
        $this->assertFalse($order->needs_attention);
        $this->assertSame(1, $this->captures());
        $this->assertSame(1, $this->statusUpdates());
        $this->assertDatabaseHas('payments', ['provider_ref' => 'PP-1', 'status' => 'paid', 'capture_ref' => 'CAP-1']);
        Notification::assertSentOnDemandTimes(OrderStatusNotification::class, 2); // dibuat + dibayar
    }

    public function test_no_money_is_captured_after_the_stock_reservation_ends(): void
    {
        $this->checkout();
        $order = Order::sole();

        $this->travel(61)->minutes();
        $this->get("/pesanan/$order->uuid/kembali")->assertRedirect("/pesanan/$order->uuid");

        $this->assertSame(0, $this->captures());
        $this->assertSame('pending', $order->refresh()->status);
    }

    public function test_captured_amount_that_differs_is_flagged(): void
    {
        $this->capturedValue = '1.00';
        $this->checkout();
        $order = Order::sole();

        $this->get("/pesanan/$order->uuid/kembali");

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertTrue($order->needs_attention);
    }

    public function test_verified_webhook_marks_paid_and_forwards_the_raw_body_for_verification(): void
    {
        $this->checkout();
        $order = Order::sole();
        $body = $this->event('PAYMENT.CAPTURE.COMPLETED', $order);

        $this->hook($body)->assertOk();

        $this->assertSame('processing', $order->refresh()->status);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/verify-webhook-signature')
            && str_contains($r->body(), '"webhook_event":'.$body)
            && $r['webhook_id'] === 'WH-1' && $r['transmission_id'] === 't-1' && $r['auth_algo'] === 'SHA256withRSA'
            && $r['transmission_sig'] === 'sig' && $r['transmission_time'] === '2026-12-03T00:00:00Z');
    }

    public function test_unverified_webhooks_are_rejected(): void
    {
        $this->checkout();
        $order = Order::sole();
        $body = $this->event('PAYMENT.CAPTURE.COMPLETED', $order);

        $this->hook($body, [])->assertUnauthorized();
        $this->verification = 'FAILURE';
        $this->hook($body)->assertUnauthorized();
        $this->verifyStatus = 500;
        $this->hook($body)->assertStatus(503); // PayPal akan mengirim ulang

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_denied_capture_marks_the_payment_failed(): void
    {
        $this->checkout();
        $order = Order::sole();

        $this->hook($this->event('PAYMENT.CAPTURE.DENIED', $order))->assertOk();

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertDatabaseHas('payments', ['provider_ref' => 'PP-1', 'status' => 'failed']);
    }

    public function test_paypal_without_a_webhook_id_counts_as_unconfigured(): void
    {
        config(['services.paypal.webhook_id' => '']);

        $this->checkout()->assertSessionHas('error');

        $this->assertDatabaseCount('payments', 0);
    }
}
