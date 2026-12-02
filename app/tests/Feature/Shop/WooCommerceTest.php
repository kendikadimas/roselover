<?php

namespace Tests\Feature\Shop;

use App\Services\WooCommerce\Catalog;
use App\Services\WooCommerce\WooCommerceClient;
use App\Services\WooCommerce\WooCommerceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WooCommerceTest extends TestCase
{
    use FakesWooCommerce, RefreshDatabase;

    public function test_catalog_is_cached_and_flushed_by_signed_webhook(): void
    {
        $this->fakeWooCommerce();
        $catalog = app(Catalog::class);

        $this->assertCount(2, $catalog->products());
        $catalog->products();
        $this->assertSame(1, $this->productListCalls());

        $this->wcWebhook('product.updated', ['id' => 11], 'delivery-1')->assertOk();
        $catalog->products();
        $this->assertSame(2, $this->productListCalls());
    }

    public function test_product_html_is_sanitized(): void
    {
        $this->fakeWooCommerce();

        $this->assertSame('<p>Halus.</p>', app(Catalog::class)->products()->firstWhere('id', 11)?->description);
    }

    public function test_webhook_with_bad_signature_is_rejected(): void
    {
        $this->wcWebhook('product.updated', ['id' => 11], 'delivery-1', 'wrong-secret')->assertUnauthorized();
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_same_delivery_is_recorded_once(): void
    {
        $this->wcWebhook('product.updated', ['id' => 11], 'delivery-1')->assertOk();
        $this->wcWebhook('product.updated', ['id' => 11], 'delivery-1')->assertOk();
        $this->assertDatabaseCount('webhook_events', 1);
    }

    public function test_creation_ping_is_acknowledged_without_processing(): void
    {
        $this->post('/webhooks/woocommerce', ['webhook_id' => 3])->assertOk();
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_reads_are_retried_but_writes_are_not(): void
    {
        config(['shop.woocommerce.url' => 'http://wc.test', 'shop.woocommerce.key' => 'ck', 'shop.woocommerce.secret' => 'cs']);
        Http::fake(['*' => Http::response(['code' => 'oops', 'message' => 'down'], 500)]);
        $client = app(WooCommerceClient::class);

        $this->assertThrows(fn () => $client->get('products'), WooCommerceException::class);
        $this->assertCount(3, Http::recorded());

        $this->assertThrows(fn () => $client->post('orders', []), WooCommerceException::class);
        $this->assertCount(4, Http::recorded());
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization'));
    }
}
