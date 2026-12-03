<?php

namespace App\Services\Shop;

use App\Models\Cart;
use App\Models\OrderItem;
use App\Services\WooCommerce\Catalog;
use App\Services\WooCommerce\WooCommerceException;
use Illuminate\Support\Facades\Auth;

/**
 * Keranjang: sesi untuk tamu, tabel carts untuk user. Hanya menyimpan id dan jumlah;
 * harga dan stok SELALU diambil ulang dari WooCommerce.
 */
class CartService
{
    private const MAX_QUANTITY = 99;

    public function __construct(private readonly Catalog $catalog) {}

    /** @return array<string, int> */
    public function items(): array
    {
        return Auth::check()
            ? (Cart::firstWhere('user_id', Auth::id())->items ?? [])
            : (array) session('cart', []);
    }

    /** @param  array<string, int>  $items */
    public function save(array $items): void
    {
        $items = array_filter($items, fn (int $quantity) => $quantity > 0);

        if (Auth::check()) {
            Cart::updateOrCreate(['user_id' => Auth::id()], ['items' => $items]);
        } else {
            session(['cart' => $items]);
        }
        session(['cart_count' => array_sum($items)]);
    }

    /** Dipanggil saat login: keranjang tamu digabung ke keranjang akun. */
    public function mergeGuest(): void
    {
        $guest = (array) session()->pull('cart', []);
        $items = $this->items();
        foreach ($guest as $key => $quantity) {
            $items[$key] = min(self::MAX_QUANTITY, ($items[$key] ?? 0) + $quantity);
        }
        $this->save($items);
    }

    /** @return string|null pesan bila tidak bisa ditambahkan */
    public function add(int $productId, int $variationId, int $quantity): ?string
    {
        $key = "$productId-$variationId";
        $items = $this->items();
        $wanted = min(self::MAX_QUANTITY, ($items[$key] ?? 0) + $quantity);
        $line = $this->line($key, $wanted);

        if ($line === null) {
            return __('cart.unavailable', ['name' => "#$productId"]);
        }
        if ($line->quantity === 0) {
            return __('cart.out_of_stock', ['name' => $line->name]);
        }

        $this->save([...$items, $key => $line->quantity]);

        return null;
    }

    /**
     * Validasi ulang seluruh isi. Jumlah disesuaikan dan barang hilang dikeluarkan,
     * masing-masing dengan pesan.
     *
     * @return array{lines: list<CartLine>, notices: list<string>}
     */
    public function resolve(): array
    {
        $items = $this->items();
        $lines = [];
        $notices = [];
        $kept = [];

        foreach ($items as $key => $quantity) {
            $line = $this->line($key, $quantity);
            if ($line === null || $line->quantity === 0) {
                $notices[] = __($line === null ? 'cart.unavailable' : 'cart.out_of_stock', ['name' => $line->name ?? "#$key"]);

                continue;
            }
            if ($line->quantity < $quantity) {
                $notices[] = __('cart.reduced', ['name' => $line->name, 'count' => $line->quantity]);
            }
            $lines[] = $line;
            $kept[$key] = $line->quantity;
        }

        if ($kept !== $items) {
            $this->save($kept);
        } else {
            session(['cart_count' => array_sum($kept)]);
        }

        return ['lines' => $lines, 'notices' => $notices];
    }

    /** Null bila produk/variasi tidak ada atau tidak dijual. */
    private function line(string $key, int $wanted): ?CartLine
    {
        [$productId, $variationId] = array_map(intval(...), explode('-', $key) + [1 => 0]);

        try {
            $product = $this->catalog->freshProduct($productId);
            if ($product->status !== 'publish' || ($product->type === 'variable') !== ($variationId > 0)) {
                return null;
            }
            $variation = $variationId > 0 ? $this->catalog->freshVariation($productId, $variationId) : null;
        } catch (WooCommerceException $e) {
            if ($e->status === 404) {
                return null;
            }
            throw $e;
        }

        $price = $variation->price ?? $product->price;
        if ($price <= 0) {
            return null;
        }

        // Variasi tanpa stok sendiri memakai stok induk.
        $ownStock = $variation === null ? $product->manageStock : $variation->manageStock;
        $managed = $ownStock || $product->manageStock;
        $stock = $ownStock && $variation !== null ? $variation->stockQuantity : $product->stockQuantity;
        $inStock = $variation->inStock ?? $product->inStock;

        $available = ! $inStock ? 0 : (! $managed ? self::MAX_QUANTITY
            : max(0, (int) $stock - $this->reserved($productId, $ownStock ? $variationId : null)));

        return new CartLine(
            key: $key,
            productId: $productId,
            variationId: $variationId,
            name: $product->localizedName(app()->getLocale()),
            variant: $variation?->label() ?? '',
            sku: $variation->sku ?? $product->sku,
            slug: $product->slug,
            price: $price,
            quantity: min($wanted, $available, self::MAX_QUANTITY),
            max: min($available, self::MAX_QUANTITY),
            weight: ($variation->weight ?? 0) ?: ($product->weight ?: (float) config('shop.shipping.default_item_weight_kg')),
            image: $variation->image ?? ($product->images[0]['src'] ?? null),
            dimensions: ($variation->dimensions ?? '') ?: $product->dimensions,
        );
    }

    /**
     * Pesanan pending belum mengurangi stok WooCommerce, jadi ditahan di sini
     * supaya dua pembeli tidak bisa memesan barang terakhir yang sama.
     */
    private function reserved(int $productId, ?int $variationId): int
    {
        return (int) OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['creating', 'pending'])
            ->where('orders.created_at', '>', now()->subMinutes((int) config('shop.reservation_minutes')))
            ->where('order_items.product_id', $productId)
            ->when($variationId !== null, fn ($q) => $q->where('order_items.variation_id', $variationId))
            ->sum('order_items.quantity');
    }
}
