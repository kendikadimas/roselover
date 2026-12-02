<?php

namespace App\Http\Controllers\Shop;

use App\Http\Requests\CatalogRequest;
use App\Services\WooCommerce\Catalog;
use App\Services\WooCommerce\Dto\Product;
use App\Support\Present;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController
{
    private const PER_PAGE = 12;

    public function __invoke(CatalogRequest $request, Catalog $catalog): Response
    {
        $filters = $request->validated();
        $all = $catalog->products();
        $category = $catalog->categories()->firstWhere('slug', $filters['kategori'] ?? null);

        $products = $all
            ->when($filters['kategori'] ?? null, fn (Collection $c, string $slug) => $c->filter(fn (Product $p) => in_array($slug, array_column($p->categories, 'slug'), true)))
            ->when($filters['ukuran'] ?? null, fn (Collection $c, string $v) => $c->filter(fn (Product $p) => in_array($v, $this->options($p, 'ukuran'), true)))
            ->when($filters['warna'] ?? null, fn (Collection $c, string $v) => $c->filter(fn (Product $p) => in_array($v, $this->options($p, 'warna'), true)));

        $products = match ($filters['urut'] ?? 'terbaru') {
            'termurah' => $products->sortBy('price'),
            'termahal' => $products->sortByDesc('price'),
            'nama' => $products->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            default => $products->sortByDesc('createdAt'),
        };

        $pages = max(1, (int) ceil($products->count() / self::PER_PAGE));
        $page = min((int) ($filters['page'] ?? 1), $pages);
        $title = $category ? $category->name : __('seo.catalog_title');

        return Inertia::render('shop/catalog', [
            'products' => $products->forPage($page, self::PER_PAGE)->map(Present::card(...))->values(),
            'total' => $products->count(),
            'page' => $page,
            'pages' => $pages,
            'filters' => (object) array_filter(array_diff_key($filters, ['page' => 0])),
            'options' => [
                'categories' => $catalog->categories()->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->values(),
                'sizes' => $all->flatMap(fn (Product $p) => $this->options($p, 'ukuran'))->unique()->values(),
                'colors' => $all->flatMap(fn (Product $p) => $this->options($p, 'warna'))->unique()->values(),
                'sorts' => CatalogRequest::SORTS,
            ],
            'title' => $title,
        ])->withViewData('seo', Seo::make(
            $title,
            __('seo.catalog_description'),
            // Canonical hanya memuat kategori: filter lain bukan halaman tersendiri.
            'katalog'.($category ? '?kategori='.$category->slug : ''),
        ));
    }

    /** @return list<string> */
    private function options(Product $p, string $attribute): array
    {
        foreach ($p->attributes as $name => $values) {
            if (strcasecmp($name, $attribute) === 0) {
                return $values;
            }
        }

        return [];
    }
}
