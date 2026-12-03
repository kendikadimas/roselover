<?php

use App\Http\Controllers\Webhooks\PaymentWebhookController;
use App\Http\Controllers\Webhooks\WooCommerceWebhookController;
use Illuminate\Support\Facades\Route;

// Tanpa grup "web": tidak ada sesi/CSRF. Setiap handler memverifikasi pengirimnya sendiri.
Route::post('webhooks/woocommerce', WooCommerceWebhookController::class)->name('webhooks.woocommerce');
// Satu rute untuk semua penyedia pembayaran: /webhooks/xendit, /webhooks/paypal, ...
Route::post('webhooks/{gateway}', PaymentWebhookController::class)->where('gateway', '[a-z]+')->middleware('throttle:120,1')->name('webhooks.payment');
