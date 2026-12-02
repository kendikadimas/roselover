<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use Illuminate\Support\Str;

/** Pesanan lokal + pasangannya di WooCommerce tiruan, dengan satu pembayaran menunggu. */
trait MakesOrders
{
    /** @param array<string, mixed> $attributes */
    protected function makeOrder(array $attributes = [], string $provider = 'xendit', string $ref = 'ps-test', string $currency = 'IDR', float $amount = 198000): Order
    {
        $wcId = 900 + Order::count();
        $this->wcOrders[$wcId] = ['id' => $wcId, 'number' => (string) $wcId, 'status' => 'pending'];

        $order = Order::create([
            'uuid' => (string) Str::uuid(), 'wc_order_id' => $wcId, 'number' => (string) $wcId, 'email' => 'buyer@example.com',
            'status' => 'pending', 'locale' => 'id', 'currency' => $currency, 'total' => $amount, 'exchange_rate' => 1,
            'subtotal_idr' => 178000, 'shipping_idr' => 20000, 'discount_idr' => 0, 'total_idr' => 198000,
            'address' => ['first_name' => 'Uji', 'country' => 'ID'], 'payment_method' => $provider,
            ...$attributes,
        ]);
        $order->payments()->create(['provider' => $provider, 'provider_ref' => $ref, 'status' => 'pending', 'currency' => $currency, 'amount' => $amount]);

        return $order;
    }
}
