<?php

namespace App\Services\Shop;

use App\Services\Shipping\ShippingQuote;

final readonly class Totals
{
    public function __construct(
        public int $subtotalIdr,
        public ShippingQuote $shipping,
        public int $discountIdr,
        public int $totalIdr,
        public string $currency,   // mata uang yang ditagihkan
        public float $rate,        // IDR per 1 unit
        public float $charge,      // jumlah yang ditagihkan
        public int $points,
    ) {}
}
