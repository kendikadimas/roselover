<?php

use App\Http\Controllers\Webhooks\WooCommerceWebhookController;
use App\Http\Controllers\Webhooks\XenditWebhookController;
use Illuminate\Support\Facades\Route;

// Tanpa grup "web": tidak ada sesi/CSRF. Setiap handler memverifikasi pengirimnya sendiri.
Route::post('webhooks/woocommerce', WooCommerceWebhookController::class)->name('webhooks.woocommerce');
Route::post('webhooks/xendit', XenditWebhookController::class)->name('webhooks.xendit');
