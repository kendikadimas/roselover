<?php

namespace App\Services\WooCommerce\Dto;

final readonly class Variation
{
    /** @param  array<string, string>  $attributes  nama atribut => nilai ('' = apa saja) */
    public function __construct(
        public int $id,
        public int $productId,
        public string $sku,
        public int $price,
        public bool $manageStock,
        public ?int $stockQuantity,
        public bool $inStock,
        public float $weight,
        public array $attributes,
        public ?string $image,
        public string $dimensions = '',
    ) {}

    /** @param  array<string, mixed>  $d */
    public static function fromArray(int $productId, array $d): self
    {
        $attributes = [];
        foreach ($d['attributes'] ?? [] as $attribute) {
            $attributes[(string) $attribute['name']] = (string) $attribute['option'];
        }

        return new self(
            id: (int) $d['id'],
            productId: $productId,
            sku: (string) ($d['sku'] ?? ''),
            price: (int) round((float) ($d['price'] ?? 0)),
            manageStock: ($d['manage_stock'] ?? false) === true,
            stockQuantity: isset($d['stock_quantity']) ? (int) $d['stock_quantity'] : null,
            inStock: ($d['stock_status'] ?? 'instock') !== 'outofstock' && ($d['status'] ?? 'publish') === 'publish',
            weight: (float) ($d['weight'] ?? 0),
            attributes: $attributes,
            image: isset($d['image']['src']) ? (string) $d['image']['src'] : null,
            dimensions: Product::dimensionsLabel((array) ($d['dimensions'] ?? [])),
        );
    }

    public function label(): string
    {
        return implode(' / ', array_filter($this->attributes));
    }
}
