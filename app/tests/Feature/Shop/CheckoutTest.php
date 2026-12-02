<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use FakesWooCommerce, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.xendit.secret_key' => 'xnd_test_key', 'services.xendit.webhook_token' => 'cb-token']);
        $this->fakeWooCommerce();
        Http::fake(['https://api.xendit.co/sessions' => fn () => Http::response([
            'payment_session_id' => 'ps-'.count(Order::all()).uniqid(),
            'payment_link_url' => 'https://checkout-staging.xendit.co/sessions/x',
            'status' => 'ACTIVE',
        ], 201)]);
        Notification::fake();
    }

    /** @return array<string, mixed> */
    private function form(array $override = []): array
    {
        return [
            'email' => 'buyer@example.com', 'phone' => '+628111111111', 'first_name' => 'Uji', 'last_name' => 'Coba',
            'line1' => 'Jalan Contoh 1', 'city' => 'Semarang', 'state' => 'Jawa Tengah', 'postcode' => '50111',
            'country' => 'ID', 'payment' => 'xendit', 'expected_total' => 89000 * 2 + 20000, ...$override,
        ];
    }

    private function addScarf(int $quantity = 2): void
    {
        $this->post('/keranjang', ['product_id' => 11, 'variation_id' => 0, 'quantity' => $quantity, 'price' => 1])->assertSessionHasNoErrors();
    }

    public function test_cart_uses_server_price_and_caps_quantity_at_stock(): void
    {
        $this->post('/keranjang', ['product_id' => 11, 'variation_id' => 0, 'quantity' => 50, 'price' => 1]);

        $this->get('/keranjang')->assertInertia(fn (Page $page) => $page
            ->component('shop/cart')
            ->where('lines.0.quantity', 5)
            ->where('lines.0.price', 89000)
            ->where('subtotal', 5 * 89000));
    }

    public function test_variable_product_requires_a_valid_variation(): void
    {
        $this->post('/keranjang', ['product_id' => 13, 'variation_id' => 0, 'quantity' => 1])->assertSessionHasErrors();
        $this->post('/keranjang', ['product_id' => 13, 'variation_id' => 14, 'quantity' => 1])->assertSessionHasNoErrors();
    }

    public function test_guest_cart_moves_to_the_account_on_login(): void
    {
        $user = User::factory()->create();
        $this->addScarf();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
        $this->get('/keranjang')->assertInertia(fn (Page $page) => $page->where('lines.0.quantity', 2));
    }

    public function test_checkout_creates_pending_woocommerce_order_and_local_mirror(): void
    {
        $this->addScarf();

        $this->post('/checkout', $this->form())->assertRedirect('https://checkout-staging.xendit.co/sessions/x');

        $order = Order::sole();
        $this->assertSame('pending', $order->status);
        $this->assertSame(500, $order->wc_order_id);
        $this->assertSame(198000, $order->total_idr);
        $this->assertSame('IDR', $order->currency);
        $wc = $this->wcOrders[500];
        $this->assertSame('pending', $wc['status']);
        $this->assertSame('178000', $wc['line_items'][0]['total']);
        $this->assertSame('20000', $wc['shipping_lines'][0]['total']);
        $this->assertContains(['key' => '_laravel_order_uuid', 'value' => $order->uuid], $wc['meta_data']);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'provider' => 'xendit', 'amount' => 198000, 'currency' => 'IDR']);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.xendit.co/sessions'
            && $r['amount'] === 198000 && $r['currency'] === 'IDR' && $r['allowed_payment_channels'] === ['CARDS']);
        $this->assertSame(0, session('cart_count'));
    }

    public function test_changed_price_is_not_charged_silently(): void
    {
        $this->addScarf();
        $this->simplePrice = '99000';

        $this->post('/checkout', $this->form())->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertCount(0, $this->wcOrders);
    }

    public function test_pending_orders_reserve_stock_to_prevent_oversell(): void
    {
        $this->addScarf(4);
        $this->post('/checkout', $this->form(['expected_total' => 4 * 89000 + 20000]));
        $this->assertDatabaseCount('orders', 1);

        // Stok WooCommerce masih 5 (pesanan pending tidak menguranginya), tapi 4 sudah dipesan.
        $this->flushSession();
        $this->addScarf(4);
        $this->get('/keranjang')->assertInertia(fn (Page $page) => $page->where('lines.0.quantity', 1));
    }

    public function test_stock_sold_out_at_checkout_blocks_the_order(): void
    {
        $this->addScarf();
        $this->simpleStock = 0;

        $this->post('/checkout', $this->form())->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_woocommerce_failure_leaves_no_payable_order(): void
    {
        $this->addScarf();
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([
            'http://wc.test/wp-json/wc/v3/orders' => Http::response(['code' => 'x', 'message' => 'down'], 500),
            'http://wc.test/*' => Http::response(['id' => 11, 'name' => 'Pashmina', 'slug' => 'pashmina', 'type' => 'simple', 'price' => '89000', 'manage_stock' => true, 'stock_quantity' => 5]),
        ]);

        $this->post('/checkout', $this->form())->assertSessionHas('error');

        $this->assertSame(0, Order::where('status', 'pending')->count());
    }
}
