<?php

use App\Http\Controllers\Shop\CatalogController;
use App\Http\Controllers\Shop\HomeController;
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

require __DIR__.'/settings.php';
