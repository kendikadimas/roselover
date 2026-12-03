<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\WooCommerce\Dto\Product;

/** Bentuk data yang boleh sampai ke browser. */
class Present
{
    /** @return array<string, mixed> */
    public static function card(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->localizedName(app()->getLocale()),
            'slug' => $p->slug,
            'price' => $p->price,
            'regularPrice' => $p->regularPrice,
            'inStock' => $p->inStock,
            'image' => $p->images[0] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    public static function order(Order $order): array
    {
        return [
            'uuid' => $order->uuid,
            'number' => $order->number,
            'status' => $order->status,
            'payable' => $order->payable(),
            'date' => $order->created_at->toDateString(),
            'currency' => $order->currency,
            'total' => $order->total,
            'rate' => $order->exchange_rate,
            'subtotalIdr' => $order->subtotal_idr,
            'shippingIdr' => $order->shipping_idr,
            'discountIdr' => $order->discount_idr,
            'totalIdr' => $order->total_idr,
            'paymentMethod' => $order->payment_method,
            'address' => $order->address,
            'tracking' => $order->tracking_number === null ? null : ['courier' => $order->shipping_courier, 'number' => $order->tracking_number],
            'items' => $order->items->map(fn (OrderItem $i) => [
                'name' => $i->name, 'variant' => $i->variant, 'quantity' => $i->quantity, 'price' => $i->price_idr,
            ])->values(),
        ];
    }
}
