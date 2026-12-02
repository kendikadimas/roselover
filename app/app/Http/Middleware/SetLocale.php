<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Grup web: pakai bahasa tersimpan. Rute toko memakai "locale:id" / "locale:en" (dari URL)
 * dan menyimpannya, sehingga halaman login/akun mengikuti.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        if ($locale !== null) {
            $request->session()->put('locale', $locale);
        }
        app()->setLocale($request->session()->get('locale', 'id') === 'en' ? 'en' : 'id');

        $response = $next($request);

        // Staging: jangan terindeks sampai go-live.
        if (! config('shop.indexable')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
