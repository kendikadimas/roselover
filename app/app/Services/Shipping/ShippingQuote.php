<?php

namespace App\Services\Shipping;

final readonly class ShippingQuote
{
    public function __construct(
        public string $zone,
        public string $label,
        public int $costIdr,
        public bool $placeholder,
    ) {}
}
