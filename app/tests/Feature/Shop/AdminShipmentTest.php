<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class AdminShipmentTest extends TestCase
{
    use FakesWooCommerce, MakesOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeWooCommerce();
        Notification::fake();
    }

    private function admin(): User
    {
        return User::factory()->create()->forceFill(['role' => 'admin']);
    }

    private function paidOrder(string $ref = 'ps-test'): Order
    {
        $order = $this->makeOrder(['status' => 'processing', 'paid_at' => now()], ref: $ref);
        $order->items()->create([
            'product_id' => 11, 'name' => 'Pashmina', 'sku' => 'SCARF', 'quantity' => 2, 'price_idr' => 89000,
            'weight_kg' => 0.2, 'dimensions' => '30 x 20 x 5 cm',
        ]);
        $this->wcOrders[$order->wc_order_id]['status'] = 'processing';

        return $order;
    }

    /** @param array<string, string> $override */
    private function ship(Order $order, array $override = []): TestResponse
    {
        return $this->actingAs($this->admin())->post("/admin/pengiriman/$order->uuid", [
            'courier' => 'FedEx', 'tracking_number' => '7700 1234', 'pickup_date' => '2026-12-04', ...$override,
        ]);
    }

    public function test_only_admins_can_see_or_change_shipments(): void
    {
        $order = $this->paidOrder();

        $this->get('/admin/pengiriman')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/pengiriman')->assertForbidden();
        $this->actingAs(User::factory()->create())->post("/admin/pengiriman/$order->uuid", [])->assertForbidden();
        $this->actingAs(User::factory()->unverified()->create()->forceFill(['role' => 'admin']))->get('/admin/pengiriman')->assertRedirect();
    }

    public function test_admin_2fa_requirement_is_enforced_when_switched_on(): void
    {
        config(['shop.admin_require_2fa' => true]);

        $this->actingAs($this->admin())->get('/admin/pengiriman')->assertForbidden();
        $this->actingAs($this->admin()->forceFill(['two_factor_confirmed_at' => now()]))->get('/admin/pengiriman')->assertOk();
    }

    public function test_processing_orders_show_everything_the_courier_portal_asks_for(): void
    {
        $order = $this->paidOrder();
        $this->makeOrder(ref: 'ps-pending');

        $this->actingAs($this->admin())->get('/admin/pengiriman')->assertInertia(fn (Page $page) => $page
            ->component('admin/shipments')
            ->has('orders.data', 1)
            ->where('orders.data.0.uuid', $order->uuid)
            ->where('orders.data.0.country', 'ID')
            ->where('orders.data.0.name', 'Uji')
            ->where('orders.data.0.weightKg', 0.4)
            ->where('orders.data.0.valueIdr', 178000)
            ->where('orders.data.0.items.0', ['name' => 'Pashmina', 'sku' => 'SCARF', 'quantity' => 2, 'dimensions' => '30 x 20 x 5 cm']));
    }

    public function test_checkout_records_weight_and_dimensions_for_the_courier(): void
    {
        $this->post('/keranjang', ['product_id' => 11, 'variation_id' => 0, 'quantity' => 1]);
        $this->post('/checkout', [
            'email' => 'buyer@example.com', 'phone' => '+628111111111', 'first_name' => 'Uji', 'last_name' => 'Coba',
            'line1' => 'Jalan 1', 'city' => 'Semarang', 'postcode' => '50111', 'country' => 'ID', 'payment' => 'xendit',
            'expected_total' => 109000,
        ]);

        $this->assertDatabaseHas('order_items', ['weight_kg' => 0.2]);
    }

    public function test_entering_a_tracking_number_completes_the_order_everywhere_once(): void
    {
        $order = $this->paidOrder();

        $this->ship($order)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->ship($order)->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertSame('7700 1234', $order->tracking_number);
        $this->assertSame('FedEx', $order->shipping_courier);
        $this->assertSame('2026-12-04', $order->pickup_date?->toDateString());
        $wc = $this->wcOrders[$order->wc_order_id];
        $this->assertSame('completed', $wc['status']);
        $this->assertContains(['key' => '_tracking_number', 'value' => '7700 1234'], $wc['meta_data']);
        $this->assertContains(['key' => '_tracking_courier', 'value' => 'FedEx'], $wc['meta_data']);
        $this->assertSame(1, $this->statusUpdates());
        Notification::assertSentOnDemandTimes(OrderStatusNotification::class, 1);
    }

    public function test_a_corrected_tracking_number_is_sent_again(): void
    {
        $order = $this->paidOrder();

        $this->ship($order);
        $this->ship($order, ['tracking_number' => '7700 9999']);

        $this->assertSame('7700 9999', $order->refresh()->tracking_number);
        $this->assertContains(['key' => '_tracking_number', 'value' => '7700 9999'], $this->wcOrders[$order->wc_order_id]['meta_data']);
        Notification::assertSentOnDemandTimes(OrderStatusNotification::class, 2);
    }

    public function test_order_cancelled_in_woocommerce_is_not_shipped(): void
    {
        $order = $this->paidOrder();
        $this->wcOrders[$order->wc_order_id]['status'] = 'cancelled';

        $this->ship($order)->assertSessionHas('error');

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertNull($order->tracking_number);
        $this->assertSame(0, $this->statusUpdates());
        Notification::assertNothingSent();
    }

    public function test_unpaid_orders_cannot_be_shipped_and_input_is_validated(): void
    {
        $pending = $this->makeOrder();
        $this->ship($pending)->assertSessionHas('error');
        $this->assertSame('pending', $pending->refresh()->status);

        $this->ship($this->paidOrder('ps-2'), ['courier' => '', 'tracking_number' => '<b>', 'pickup_date' => 'besok'])
            ->assertSessionHasErrors(['courier', 'tracking_number', 'pickup_date']);
    }

    public function test_woocommerce_failure_changes_nothing(): void
    {
        $order = $this->paidOrder();
        unset($this->wcOrders[$order->wc_order_id]);

        $this->ship($order)->assertSessionHas('error');

        $this->assertSame('processing', $order->refresh()->status);
        $this->assertNull($order->tracking_number);
        Notification::assertNothingSent();
    }

    public function test_admin_role_is_granted_from_the_command_line_only(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);
        $this->assertSame('customer', $user->refresh()->role);

        $this->artisan('admin:grant staff@example.com')->assertSuccessful();
        $this->assertSame('admin', $user->refresh()->role);
        $this->artisan('admin:grant nobody@example.com')->assertFailed();

        $this->post('/register', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'password-123', 'password_confirmation' => 'password-123', 'role' => 'admin']);
        $this->assertSame('customer', User::where('email', 'x@example.com')->sole()->role);
        Http::assertNothingSent();
    }
}
