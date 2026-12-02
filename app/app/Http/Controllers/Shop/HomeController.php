<?php

namespace App\Http\Controllers\Shop;

use App\Services\WooCommerce\Catalog;
use App\Services\WooCommerce\Dto\Category;
use App\Services\WooCommerce\Dto\Product;
use App\Support\Present;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController
{
    public function __invoke(Catalog $catalog): Response
    {
        $products = $catalog->products()->sortByDesc('createdAt');

        return Inertia::render('shop/home', [
            'categories' => $catalog->categories()->take(3)->map(fn (Category $c) => [
                'name' => $c->name,
                'slug' => $c->slug,
                // Tanpa gambar kategori, pinjam foto produk pertama di kategori itu.
                'image' => $c->image ?? $products->first(fn (Product $p) => in_array($c->slug, array_column($p->categories, 'slug'), true))?->images[0]['src'] ?? null,
            ])->values(),
            'latest' => $products->take(8)->map(Present::card(...))->values(),
        ])->withViewData('seo', Seo::make(__('seo.home_title'), __('seo.home_description'), '/', jsonLd: [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => config('shop.brand.name'),
            'url' => Seo::url('/', 'id'),
        ]));
    }
}
