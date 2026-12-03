<?php

namespace App\Providers;

use App\Services\Shipping\ShippingRateProvider;
use App\Services\Shop\CartService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Kurir dipilih dari config; nama tak dikenal gagal keras, bukan diam-diam memakai yang lain.
        $this->app->bind(ShippingRateProvider::class, fn ($app) => $app->make(
            (string) config('shop.shipping.providers.'.config('shop.shipping.provider')),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        Event::listen(Login::class, fn () => app(CartService::class)->mergeGuest());

        // Hanya bila php.ini mesin tidak punya CA bundle yang benar (umum di Windows).
        if ($bundle = config('services.ca_bundle')) {
            Http::globalOptions(['verify' => $bundle]);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
