<?php

namespace App\Services\WooCommerce\Dto;

use App\Services\WooCommerce\Html;

final readonly class Product
{
    /**
     * @param  list<array{id: int, name: string, slug: string}>  $categories
     * @param  list<array{src: string, alt: string, srcset: string}>  $images
     * @param  array<string, list<string>>  $attributes  nama atribut => pilihan
     * @param  list<int>  $variationIds
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $nameEn,
        public string $slug,
        public string $type,
        public string $status,
        public string $sku,
        public int $price,
        public int $regularPrice,
        public bool $manageStock,
        public ?int $stockQuantity,
        public bool $inStock,
        public float $weight,
        public string $description,
        public string $descriptionEn,
        public string $material,
        public string $care,
        public array $categories,
        public array $images,
        public array $attributes,
        public array $variationIds,
        public string $createdAt,
        public int $totalSales,
        public string $dimensions = '',
    ) {}

    /**
     * "P x L x T cm", kosong bila ada sisi yang belum diisi.
     *
     * @param  array<string, mixed>  $d
     */
    public static function dimensionsLabel(array $d): string
    {
        $sides = array_filter([$d['length'] ?? '', $d['width'] ?? '', $d['height'] ?? ''], fn ($v) => (float) $v > 0);

        return count($sides) === 3 ? implode(' x ', $sides).' cm' : '';
    }

    /** @param  array<string, mixed>  $d */
    public static function fromArray(array $d): self
    {
        $meta = array_column($d['meta_data'] ?? [], 'value', 'key');
        $attributes = [];
        foreach ($d['attributes'] ?? [] as $attribute) {
            $attributes[(string) $attribute['name']] = array_values(array_map(strval(...), $attribute['options'] ?? []));
        }

        return new self(
            id: (int) $d['id'],
            name: (string) $d['name'],
            nameEn: (string) ($meta['_name_en'] ?? ''),
            slug: (string) $d['slug'],
            type: (string) $d['type'],
            status: (string) ($d['status'] ?? 'publish'),
            sku: (string) ($d['sku'] ?? ''),
            price: (int) round((float) ($d['price'] ?? 0)),
            regularPrice: (int) round((float) ($d['regular_price'] ?? 0)),
            manageStock: ($d['manage_stock'] ?? false) === true,
            stockQuantity: isset($d['stock_quantity']) ? (int) $d['stock_quantity'] : null,
            inStock: ($d['stock_status'] ?? 'instock') !== 'outofstock',
            weight: (float) ($d['weight'] ?? 0),
            description: Html::clean((string) ($d['description'] ?? '')),
            descriptionEn: Html::clean((string) ($meta['_description_en'] ?? '')),
            material: (string) ($meta['_material'] ?? ''),
            care: (string) ($meta['_care'] ?? ''),
            categories: array_values(array_map(fn (array $c) => ['id' => (int) $c['id'], 'name' => (string) $c['name'], 'slug' => (string) $c['slug']], $d['categories'] ?? [])),
            images: array_values(array_map(fn (array $i) => ['src' => (string) $i['src'], 'alt' => (string) ($i['alt'] ?? ''), 'srcset' => (string) ($i['srcset'] ?? '')], $d['images'] ?? [])),
            attributes: $attributes,
            variationIds: array_values(array_map(intval(...), $d['variations'] ?? [])),
            createdAt: (string) ($d['date_created'] ?? ''),
            totalSales: (int) ($d['total_sales'] ?? 0),
            dimensions: self::dimensionsLabel((array) ($d['dimensions'] ?? [])),
        );
    }

    public function localizedName(string $locale): string
    {
        return $locale === 'en' && $this->nameEn !== '' ? $this->nameEn : $this->name;
    }

    public function localizedDescription(string $locale): string
    {
        return $locale === 'en' && $this->descriptionEn !== '' ? $this->descriptionEn : $this->description;
    }
}
