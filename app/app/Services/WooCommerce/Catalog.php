<?php

namespace App\Services\WooCommerce;

use App\Services\WooCommerce\Dto\Category;
use App\Services\WooCommerce\Dto\Product;
use App\Services\WooCommerce\Dto\Variation;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Katalog ber-cache. Yang disimpan array mentah (Laravel membatasi unserialize objek).
 * Invalidasi: ganti nomor versi, sehingga semua kunci lama langsung tidak terpakai.
 *
 * ponytail: seluruh katalog dimuat lalu difilter di PHP; cukup untuk ratusan produk.
 * Bila ribuan, pindah ke tabel indeks lokal.
 */
class Catalog
{
    public function __construct(private readonly WooCommerceClient $client) {}

    /** @return Collection<int, Product> */
    public function products(): Collection
    {
        $rows = $this->remember('products', fn () => $this->client->all('products', ['status' => 'publish']));

        return collect($rows)->map(Product::fromArray(...));
    }

    public function findBySlug(string $slug): ?Product
    {
        return $this->products()->first(fn (Product $p) => $p->slug === $slug);
    }

    public function find(int $id): ?Product
    {
        return $this->products()->first(fn (Product $p) => $p->id === $id);
    }

    /** @return Collection<int, Variation> */
    public function variations(int $productId): Collection
    {
        $rows = $this->remember("variations.$productId", fn () => $this->client->all("products/$productId/variations"));

        return collect($rows)->map(fn (array $d) => Variation::fromArray($productId, $d));
    }

    /** @return Collection<int, Category> */
    public function categories(): Collection
    {
        $rows = $this->remember('categories', fn () => $this->client->all('products/categories', ['hide_empty' => true]));

        return collect($rows)->map(Category::fromArray(...))->reject(fn (Category $c) => $c->slug === 'uncategorized')->values();
    }

    /** Tanpa cache: dipakai saat cart/checkout supaya harga dan stok selalu aktual. */
    public function freshProduct(int $id): Product
    {
        return Product::fromArray($this->client->get("products/$id"));
    }

    public function freshVariation(int $productId, int $variationId): Variation
    {
        return Variation::fromArray($productId, $this->client->get("products/$productId/variations/$variationId"));
    }

    public function flush(): void
    {
        Cache::forever('wc.version', Str::random(8));
    }

    /**
     * @param  Closure(): array<mixed>  $load
     * @return array<mixed>
     */
    private function remember(string $key, Closure $load): array
    {
        $version = Cache::get('wc.version', '0');

        return Cache::remember("wc.$version.$key", (int) config('shop.catalog_ttl'), $load);
    }
}
