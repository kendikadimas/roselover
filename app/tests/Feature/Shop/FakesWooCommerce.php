<?php

namespace Tests\Feature\Shop;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

/**
 * WooCommerce tiruan: produk 11 (sederhana, 89000, stok 5) dan 13 (variabel, variasi 14 = S/Hitam,
 * 289000, stok 2). Pesanan disimpan di $this->wcOrders.
 */
trait FakesWooCommerce
{
    /** @var array<int, array<string, mixed>> */
    protected array $wcOrders = [];

    protected int $simpleStock = 5;

    protected int $variationStock = 2;

    protected string $simplePrice = '89000';

    protected function fakeWooCommerce(): void
    {
        config(['shop.woocommerce.url' => 'http://wc.test', 'shop.woocommerce.key' => 'ck_test', 'shop.woocommerce.secret' => 'cs_test']);

        Http::fake(['http://wc.test/*' => function (Request $request) {
            $path = trim(str_replace('/wp-json/wc/v3', '', (string) parse_url($request->url(), PHP_URL_PATH)), '/');

            return match (true) {
                $path === 'products' => Http::response([$this->simple(), $this->variable()], 200, ['X-WP-TotalPages' => '1']),
                $path === 'products/11' => Http::response($this->simple()),
                $path === 'products/13' => Http::response($this->variable()),
                $path === 'products/13/variations' => Http::response([$this->variation()], 200, ['X-WP-TotalPages' => '1']),
                $path === 'products/13/variations/14' => Http::response($this->variation()),
                $path === 'products/categories' => Http::response([['id' => 5, 'name' => 'Gamis', 'slug' => 'gamis', 'count' => 2, 'parent' => 0]], 200, ['X-WP-TotalPages' => '1']),
                $path === 'orders' && $request->method() === 'POST' => $this->createWcOrder($request->data()),
                (bool) preg_match('#^orders/(\d+)$#', $path, $m) => $this->handleWcOrder((int) $m[1], $request),
                default => Http::response(['code' => 'not_found', 'message' => $path], 404),
            };
        }]);
    }

    protected function productListCalls(): int
    {
        return Http::recorded(fn (Request $r) => preg_match('#/wc/v3/products(\?|$)#', $r->url()) === 1)->count();
    }

    protected function statusUpdates(): int
    {
        return Http::recorded(fn (Request $r) => $r->method() === 'PUT' && str_contains($r->url(), '/orders/') && isset($r->data()['status']))->count();
    }

    /** @param array<string, mixed> $payload */
    protected function wcWebhook(string $topic, array $payload, string $delivery, string $secret = 'hook-secret'): TestResponse
    {
        config(['shop.woocommerce.webhook_secret' => 'hook-secret']);
        $body = (string) json_encode($payload);

        return $this->call('POST', '/webhooks/woocommerce', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_TOPIC' => $topic,
            'HTTP_X_WC_WEBHOOK_DELIVERY_ID' => $delivery,
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', $body, $secret, true)),
        ], content: $body);
    }

    /** @return array<string, mixed> */
    private function simple(): array
    {
        return [
            'id' => 11, 'name' => 'Pashmina', 'slug' => 'pashmina', 'type' => 'simple', 'status' => 'publish', 'sku' => 'SCARF',
            'price' => $this->simplePrice, 'regular_price' => $this->simplePrice, 'manage_stock' => true,
            'stock_quantity' => $this->simpleStock, 'stock_status' => $this->simpleStock > 0 ? 'instock' : 'outofstock',
            'weight' => '0.2', 'description' => '<p>Halus.</p><script>alert(1)</script>', 'short_description' => '',
            'categories' => [['id' => 5, 'name' => 'Gamis', 'slug' => 'gamis']], 'images' => [], 'attributes' => [],
            'variations' => [], 'meta_data' => [['key' => '_name_en', 'value' => 'Pashmina EN']],
            'date_created' => '2026-11-01T00:00:00',
        ];
    }

    /** @return array<string, mixed> */
    private function variable(): array
    {
        return [
            'id' => 13, 'name' => 'Gamis', 'slug' => 'gamis-siluet', 'type' => 'variable', 'status' => 'publish', 'sku' => 'DRESS',
            'price' => '289000', 'manage_stock' => false, 'stock_status' => 'instock', 'weight' => '0.5', 'description' => '',
            'categories' => [['id' => 5, 'name' => 'Gamis', 'slug' => 'gamis']], 'images' => [],
            'attributes' => [
                ['name' => 'Ukuran', 'options' => ['S'], 'variation' => true],
                ['name' => 'Warna', 'options' => ['Hitam'], 'variation' => true],
            ],
            'variations' => [14], 'meta_data' => [], 'date_created' => '2026-11-02T00:00:00',
        ];
    }

    /** @return array<string, mixed> */
    private function variation(): array
    {
        return [
            'id' => 14, 'sku' => 'DRESS-S-HITAM', 'price' => '289000', 'manage_stock' => true,
            'stock_quantity' => $this->variationStock, 'stock_status' => $this->variationStock > 0 ? 'instock' : 'outofstock',
            'status' => 'publish', 'weight' => '',
            'attributes' => [['name' => 'Ukuran', 'option' => 'S'], ['name' => 'Warna', 'option' => 'Hitam']],
        ];
    }

    /** @param array<string, mixed> $data */
    private function createWcOrder(array $data): mixed
    {
        $id = 500 + count($this->wcOrders);
        $this->wcOrders[$id] = [...$data, 'id' => $id, 'number' => (string) $id, 'status' => $data['status'] ?? 'pending'];

        return Http::response($this->wcOrders[$id], 201);
    }

    private function handleWcOrder(int $id, Request $request): mixed
    {
        if (! isset($this->wcOrders[$id])) {
            return Http::response(['code' => 'not_found', 'message' => 'order'], 404);
        }
        if ($request->method() === 'PUT') {
            $this->wcOrders[$id] = [...$this->wcOrders[$id], ...$request->data()];
        }

        return Http::response($this->wcOrders[$id]);
    }
}
