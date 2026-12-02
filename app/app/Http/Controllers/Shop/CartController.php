<?php

namespace App\Http\Controllers\Shop;

use App\Services\Shop\CartService;
use App\Services\WooCommerce\WooCommerceException;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CartController
{
    public function __construct(private readonly CartService $cart) {}

    public function show(): Response
    {
        $notices = [];
        $lines = [];
        try {
            ['lines' => $lines, 'notices' => $notices] = $this->cart->resolve();
        } catch (WooCommerceException $e) {
            report($e);
            $notices = [__('cart.store_down')];
        }

        return Inertia::render('shop/cart', [
            'lines' => $lines,
            'subtotal' => array_sum(array_map(fn ($l) => $l->total(), $lines)),
            'notices' => $notices,
        ])->withViewData('seo', Seo::make(__('cart.title'), __('cart.title'), 'keranjang', noindex: true));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'variation_id' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $error = $this->cart->add((int) $data['product_id'], (int) $data['variation_id'], (int) $data['quantity']);
        } catch (WooCommerceException $e) {
            report($e);
            $error = __('cart.store_down');
        }
        if ($error !== null) {
            throw ValidationException::withMessages(['quantity' => $error]);
        }

        return back()->with('success', __('cart.added'));
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99']]);
        $items = $this->cart->items();
        if (isset($items[$key])) {
            $this->cart->save([...$items, $key => (int) $data['quantity']]);
        }

        // Halaman keranjang memvalidasi ulang stok & harga dan menampilkan penyesuaian.
        return back()->with('success', __('cart.updated'));
    }

    public function destroy(string $key): RedirectResponse
    {
        $items = $this->cart->items();
        unset($items[$key]);
        $this->cart->save($items);

        return back()->with('success', __('cart.updated'));
    }
}
