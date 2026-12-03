<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** Perilaku pembayaran lewat antarmuka PaymentGateway, tanpa penyedia tertentu. */
class PaymentGatewayTest extends TestCase
{
    use FakesWooCommerce, MakesOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.payments.gateways.fake' => FakeGateway::class, 'shop.payments.enabled' => ['fake']]);
        $this->fakeWooCommerce();
        Notification::fake();
    }

    private function order(string $ref = 'fk-1', string $gateway = 'fake'): Order
    {
        return $this->makeOrder(gateway: $gateway, ref: $ref);
    }

    /** @param array<string, mixed> $override */
    private function hook(string $status, array $override = [], string $token = 'ok'): TestResponse
    {
        return $this->postJson('/webhooks/fake', [
            'type' => "payment.$status", 'id' => 'fk-1', 'status' => $status, 'amount' => 198000, 'currency' => 'IDR', ...$override,
        ], ['x-fake-token' => $token]);
    }

    public function test_unverified_webhook_is_rejected(): void
    {
        $order = $this->order();

        $this->hook('paid', token: 'nope')->assertUnauthorized();

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_unknown_gateway_webhook_is_not_found(): void
    {
        $this->postJson('/webhooks/nothing', [])->assertNotFound();
    }

    public function test_paid_event_moves_order_to_processing_in_both_systems(): void
    {
        $order = $this->order();

        $this->hook('paid')->assertOk();

        $this->assertSame('processing', $order->refresh()->status);
        $this->assertSame('processing', $this->wcOrders[$order->wc_order_id]['status']);
        $this->assertDatabaseHas('payments', ['gateway' => 'fake', 'provider_ref' => 'fk-1', 'status' => 'paid', 'capture_ref' => 'cap-1']);
        Notification::assertSentOnDemandTimes(OrderStatusNotification::class, 1);
    }

    public function test_same_event_twice_causes_exactly_one_transition(): void
    {
        $this->order();

        $this->hook('paid')->assertOk();
        $this->hook('paid')->assertOk();

        $this->assertSame(1, $this->statusUpdates());
        $this->assertDatabaseCount('webhook_events', 1);
        Notification::assertSentOnDemandTimes(OrderStatusNotification::class, 1);
    }

    public function test_second_event_for_an_already_paid_payment_does_not_raise_a_false_alarm(): void
    {
        $order = $this->order();

        $this->hook('paid')->assertOk();
        $this->hook('paid', ['type' => 'payment.paid.again'])->assertOk();

        $this->assertFalse($order->refresh()->needs_attention);
        $this->assertSame(1, $this->statusUpdates());
    }

    public function test_amount_mismatch_does_not_mark_paid(): void
    {
        $order = $this->order();

        $this->hook('paid', ['amount' => 1000])->assertOk();

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertTrue($order->needs_attention);
        $this->assertSame(0, $this->statusUpdates());
    }

    public function test_expired_and_failed_events_keep_the_order_pending(): void
    {
        $order = $this->order();

        $this->hook('expired')->assertOk();
        $this->assertDatabaseHas('payments', ['provider_ref' => 'fk-1', 'status' => 'expired']);

        $other = $this->order('fk-2');
        $this->hook('failed', ['id' => 'fk-2'])->assertOk();
        $this->assertDatabaseHas('payments', ['provider_ref' => 'fk-2', 'status' => 'failed']);

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertSame('pending', $other->refresh()->status);
    }

    public function test_payment_after_cancellation_is_flagged_not_revived(): void
    {
        $order = $this->order();
        $order->update(['status' => 'cancelled']);

        $this->hook('paid')->assertOk();

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertTrue($order->needs_attention);
        $this->assertSame(0, $this->statusUpdates());
    }

    public function test_one_gateway_cannot_mark_another_gateways_order_paid(): void
    {
        $order = $this->order('ps-shared', 'xendit');

        // Id eksternal sama, tetapi pengirimnya gateway lain.
        $this->hook('paid', ['id' => 'ps-shared'])->assertOk();

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertSame(0, $this->statusUpdates());
    }

    public function test_event_naming_a_different_order_is_not_applied(): void
    {
        $order = $this->order();

        $this->hook('paid', ['order' => '00000000-0000-0000-0000-000000000000'])->assertOk();

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertTrue($order->needs_attention);
    }

    /** @return array<string, mixed> */
    private function form(string $payment): array
    {
        return [
            'email' => 'buyer@example.com', 'phone' => '+628111111111', 'first_name' => 'Uji', 'last_name' => 'Coba',
            'line1' => 'Jalan Contoh 1', 'city' => 'Semarang', 'state' => 'Jawa Tengah', 'postcode' => '50111',
            'country' => 'ID', 'payment' => $payment, 'expected_total' => 89000 + 20000,
        ];
    }

    public function test_checkout_starts_a_payment_through_the_chosen_gateway(): void
    {
        $this->post('/keranjang', ['product_id' => 11, 'variation_id' => 0, 'quantity' => 1]);

        $this->post('/checkout', $this->form('fake'))->assertRedirect('https://fake.test/pay');

        $order = Order::sole();
        $this->assertSame('fake', $order->payment_method);
        $this->assertSame('Fake', $this->wcOrders[$order->wc_order_id]['payment_method_title']);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'gateway' => 'fake', 'provider_ref' => "fake-$order->uuid", 'amount' => 109000]);
    }

    public function test_inactive_gateway_is_rejected_for_new_payments(): void
    {
        $this->post('/keranjang', ['product_id' => 11, 'variation_id' => 0, 'quantity' => 1]);

        $this->post('/checkout', $this->form('xendit'))->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('orders', 0);

        $order = $this->order('ps-1', 'xendit');
        $this->post("/pesanan/$order->uuid/bayar")->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_checkout_lists_only_enabled_methods(): void
    {
        $this->post('/keranjang', ['product_id' => 11, 'variation_id' => 0, 'quantity' => 1]);

        $this->get('/checkout?payment=xendit')->assertInertia(fn (Page $page) => $page
            ->where('payment', 'fake')
            ->where('methods', ['fake' => true]));

        config(['shop.payments.enabled' => ['fake', 'xendit']]);
        $this->get('/checkout')->assertInertia(fn (Page $page) => $page
            ->where('methods', ['fake' => true, 'xendit' => false]));
    }
}
