<?php

use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CatalogController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\PageController;
use App\Http\Controllers\Shop\PreferenceController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\SitemapController;
use Illuminate\Support\Facades\Route;

// Rute toko didaftarkan dua kali: bahasa Indonesia di "/", Inggris di "/en".
$storefront = function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('katalog', CatalogController::class)->name('catalog');
    Route::get('produk/{slug}', ProductController::class)->name('product');

    Route::get('keranjang', [CartController::class, 'show'])->name('cart');
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('keranjang', [CartController::class, 'store'])->name('cart.store');
        Route::patch('keranjang/{key}', [CartController::class, 'update'])->where('key', '\d+-\d+')->name('cart.update');
        Route::delete('keranjang/{key}', [CartController::class, 'destroy'])->where('key', '\d+-\d+')->name('cart.destroy');
    });

    Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
    Route::get('pesanan/{order}', [OrderController::class, 'show'])->name('order');
    Route::get('pesanan/{order}/kembali', [OrderController::class, 'returned'])->middleware('throttle:checkout')->name('order.return');
    Route::post('pesanan/{order}/bayar', [OrderController::class, 'pay'])->middleware('throttle:checkout')->name('order.pay');

    foreach (PageController::PAGES as $path => $page) {
        Route::get($path, PageController::class)->defaults('page', $page)->name("page.$page");
    }
};

Route::middleware('locale:id')->group($storefront);
Route::middleware('locale:en')->prefix('en')->name('en.')->group($storefront);

Route::post('preferensi', PreferenceController::class)->name('preferences');
Route::get('sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('robots.txt', [SitemapController::class, 'robots']);

Route::redirect('dashboard', '/')->name('dashboard');

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->group(function () {
    Route::redirect('/', '/admin/pengiriman');
    Route::get('pengiriman', [ShipmentController::class, 'index'])->name('admin.shipments');
    Route::post('pengiriman/{order}', [ShipmentController::class, 'store'])->name('admin.shipments.store');
});

require __DIR__.'/settings.php';
