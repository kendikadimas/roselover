<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class XenditWebhookTest extends TestCase
{
    use FakesWooCommerce, MakesOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.xendit.webhook_token' => 'cb-token']);
        $this->fakeWooCommerce();
        Notification::fake();
    }

    private function hook(string $event, int|float $amount = 198000, string $token = 'cb-token'): TestResponse
    {
        return $this->postJson('/webhooks/xendit', [
            'event' => $event,
            'data' => ['payment_session_id' => 'ps-test', 'amount' => $amount, 'currency' => 'IDR', 'payment_id' => 'py-1'],
        ], ['x-callback-token' => $token]);
    }

    public function test_wrong_token_is_rejected(): void
    {
        $this->makeOrder();

        $this->hook('payment_session.completed', token: 'nope')->assertUnauthorized();

        $this->assertSame('pending', Order::sole()->status);
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_completed_session_moves_order_to_processing_in_both_systems(): void
    {
        $order = $this->makeOrder();

        $this->hook('payment_session.completed')->assertOk();

        $this->assertSame('processing', $order->refresh()->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('processing', $this->wcOrders[$order->wc_order_id]['status']);
        $this->assertDatabaseHas('payments', ['provider_ref' => 'ps-test', 'status' => 'paid']);
        Notification::assertSentOnDemandTimes(OrderStatusNotification::class, 1);
    }

    public function test_same_webhook_twice_causes_exactly_one_transition(): void
    {
        $this->makeOrder();

        $this->hook('payment_session.completed')->assertOk();
        $this->hook('payment_session.completed')->assertOk();

        $this->assertSame(1, $this->statusUpdates());
        $this->assertDatabaseCount('webhook_events', 1);
        Notification::assertSentOnDemandTimes(OrderStatusNotification::class, 1);
    }

    public function test_amount_mismatch_does_not_mark_paid(): void
    {
        $order = $this->makeOrder();

        $this->hook('payment_session.completed', 1000)->assertOk();

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertSame(0, $this->statusUpdates());
    }

    public function test_expired_session_marks_payment_expired_but_keeps_order_pending(): void
    {
        $order = $this->makeOrder();

        $this->hook('payment_session.expired')->assertOk();

        $this->assertSame('pending', $order->refresh()->status);
        $this->assertDatabaseHas('payments', ['provider_ref' => 'ps-test', 'status' => 'expired']);
    }

    public function test_unpaid_orders_are_cancelled_after_the_deadline(): void
    {
        $old = $this->makeOrder();
        $old->forceFill(['created_at' => now()->subHours(3)])->save();
        $fresh = $this->makeOrder(ref: 'ps-2');

        $this->assertFalse($old->payable());
        $this->artisan('orders:cancel-expired')->assertSuccessful();

        $this->assertSame('cancelled', $old->refresh()->status);
        $this->assertSame('cancelled', $this->wcOrders[$old->wc_order_id]['status']);
        $this->assertSame('pending', $fresh->refresh()->status);
    }

    public function test_woocommerce_order_webhook_syncs_the_mirror(): void
    {
        $order = $this->makeOrder();
        $this->wcOrders[$order->wc_order_id]['status'] = 'completed';

        $this->wcWebhook('order.updated', ['id' => $order->wc_order_id, 'status' => 'processing'], 'd-9')->assertOk();

        // Status diambil dari WooCommerce, bukan dari isi payload yang bisa usang.
        $this->assertSame('completed', $order->refresh()->status);
    }

    public function test_payment_after_cancellation_is_flagged_not_revived(): void
    {
        $order = $this->makeOrder();
        $order->update(['status' => 'cancelled']);

        $this->hook('payment_session.completed')->assertOk();

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertTrue($order->needs_attention);
        $this->assertSame(0, $this->statusUpdates());
    }
}
