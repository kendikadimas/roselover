<?php

namespace App\Http\Controllers\Shop;

use App\Services\WooCommerce\Catalog;
use App\Services\WooCommerce\Dto\Product;
use App\Services\WooCommerce\Dto\Variation;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ProductController
{
    public function __invoke(Catalog $catalog, string $slug): Response
    {
        $product = $catalog->findBySlug($slug) ?? abort(404);
        $variations = $product->type === 'variable' ? $catalog->variations($product->id) : collect();
        $locale = app()->getLocale();
        $name = $product->localizedName($locale);
        $description = $product->localizedDescription($locale);

        return Inertia::render('shop/product', [
            'product' => [
                'id' => $product->id,
                'name' => $name,
                'sku' => $product->sku,
                'price' => $product->price,
                'regularPrice' => $product->regularPrice,
                'inStock' => $product->inStock,
                'stock' => $product->manageStock ? $product->stockQuantity : null,
                'type' => $product->type,
                'description' => $description,
                'material' => $product->material,
                'care' => $product->care,
                'categories' => $product->categories,
                'images' => $product->images,
                'attributes' => (object) ($product->type === 'variable' ? $product->attributes : []),
                'variations' => $variations->map(fn (Variation $v) => [
                    'id' => $v->id,
                    'attributes' => (object) $v->attributes,
                    'price' => $v->price,
                    'inStock' => $v->inStock,
                    'stock' => $v->manageStock ? $v->stockQuantity : null,
                    'image' => $v->image,
                ])->values(),
            ],
        ])->withViewData('seo', Seo::make(
            $name,
            $description !== '' ? $description : __('seo.catalog_description'),
            "produk/$product->slug",
            $product->images[0]['src'] ?? null,
            $this->jsonLd($product, $variations, $name, $description),
            type: 'product',
        ));
    }

    /**
     * Harga JSON-LD selalu IDR (harga katalog sebenarnya).
     *
     * @param  Collection<int, Variation>  $variations
     * @return array<string, mixed>
     */
    private function jsonLd(Product $product, Collection $variations, string $name, string $description): array
    {
        $url = Seo::url("produk/$product->slug");
        $offer = fn (string $sku, int $price, bool $inStock) => [
            '@type' => 'Offer',
            'sku' => $sku,
            'price' => $price,
            'priceCurrency' => 'IDR',
            'availability' => 'https://schema.org/'.($inStock ? 'InStock' : 'OutOfStock'),
            'url' => $url,
        ];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $name,
            'sku' => $product->sku,
            'description' => trim(strip_tags($description)),
            'image' => array_column($product->images, 'src'),
            'brand' => ['@type' => 'Brand', 'name' => config('shop.brand.name')],
            'offers' => $variations->isEmpty()
                ? $offer($product->sku, $product->price, $product->inStock)
                : $variations->map(fn (Variation $v) => $offer($v->sku, $v->price, $v->inStock))->values()->all(),
        ]);
    }
}
