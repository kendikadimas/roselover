<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user?->role === 'admin', 403);
        abort_if(config('shop.admin_require_2fa') && $user->two_factor_confirmed_at === null, 403, 'Aktifkan 2FA di pengaturan akun terlebih dahulu.');

        return $next($request);
    }
}
