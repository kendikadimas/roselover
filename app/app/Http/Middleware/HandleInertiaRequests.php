<?php

namespace App\Http\Middleware;

use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Props bersama. Closure = dihitung setelah middleware rute (locale) berjalan.
     * Hanya data publik: jangan pernah memasukkan config WooCommerce/pembayaran.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $currency = app(Currency::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'locale' => fn () => app()->getLocale(),
            'messages' => fn () => File::json(lang_path(app()->getLocale().'.json')),
            'currency' => fn () => [
                'code' => $code = $currency->current(),
                'rate' => $currency->rate($code),
                'decimals' => $currency->decimals($code),
                'options' => array_keys((array) config('shop.currencies')),
            ],
            'brand' => fn () => config('shop.brand'),
            'cartCount' => fn () => (int) $request->session()->get('cart_count', 0),
            'flash' => fn () => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')],
        ];
    }
}
