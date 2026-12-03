<?php

namespace App\Services\Shop;

/** Baris keranjang hasil validasi server: harga & stok dari WooCommerce saat ini. */
final readonly class CartLine
{
    public function __construct(
        public string $key,
        public int $productId,
        public int $variationId,
        public string $name,
        public string $variant,
        public string $sku,
        public string $slug,
        public int $price,
        public int $quantity,
        public int $max,
        public float $weight,
        public ?string $image,
        public string $dimensions = '',
    ) {}

    public function total(): int
    {
        return $this->price * $this->quantity;
    }
}
