<?php

namespace App\Support;

use App\Services\WooCommerce\Dto\Product;

/** Bentuk data produk yang boleh sampai ke browser. */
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
}
