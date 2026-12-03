<?php

use App\Services\Payments\PayPalGateway;
use App\Services\Payments\XenditGateway;

return [

    // Hanya dipakai di server. Jangan pernah dimasukkan ke props Inertia.
    'woocommerce' => [
        'url' => env('WC_URL'),
        'key' => env('WC_CONSUMER_KEY'),
        'secret' => env('WC_CONSUMER_SECRET'),
        'webhook_secret' => env('WC_WEBHOOK_SECRET'),
        'timeout' => 15,
    ],

    // Pengaman bila webhook invalidasi tidak sampai.
    'catalog_ttl' => (int) env('CATALOG_CACHE_TTL', 600),

    // Staging wajib noindex. Set true HANYA saat go-live.
    'indexable' => (bool) env('SEO_INDEXABLE', false),

    // 'rate' = cadangan manual: berapa IDR untuk 1 unit. Dipakai bila sumber kurs gagal.
    'currencies' => [
        'IDR' => ['decimals' => 0, 'rate' => 1],
        'USD' => ['decimals' => 2, 'rate' => 18300],
        'SGD' => ['decimals' => 2, 'rate' => 14200],
        'MYR' => ['decimals' => 2, 'rate' => 4430],
    ],
    // Frankfurter: gratis, tanpa API key (https://frankfurter.dev).
    'rates_url' => env('RATES_URL', 'https://api.frankfurter.dev/v2/rates'),

    // Menit stok "ditahan" untuk pesanan yang belum dibayar (>= masa berlaku sesi pembayaran).
    'reservation_minutes' => 60,
    // Pembayaran (ulang) hanya boleh DIMULAI dalam jendela ini, supaya sesi pembayaran (30 mnt)
    // selalu berakhir sebelum reservasi stok habis.
    'payment_window_minutes' => 30,
    // Pesanan pending yang lebih tua dari ini dibatalkan otomatis.
    'cancel_after_minutes' => 120,

    // PLACEHOLDER: tarif sementara sampai akun DHL Express aktif. Bukan tarif DHL.
    'shipping' => [
        'default_item_weight_kg' => 0.5,
        'zones' => [
            'indonesia' => ['label' => 'Indonesia', 'countries' => ['ID'], 'rate_idr' => 20000, 'max_kg' => 30],
            'asean' => ['label' => 'Asia Tenggara', 'countries' => ['SG', 'MY', 'TH', 'PH', 'VN', 'BN', 'KH', 'LA', 'MM', 'TL'], 'rate_idr' => 200000, 'max_kg' => 30],
            'world' => ['label' => 'Internasional', 'countries' => ['*'], 'rate_idr' => 450000, 'max_kg' => 30],
        ],
    ],

    'payments' => [
        // Urutan = urutan tampil; yang pertama jadi pilihan awal.
        'enabled' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('PAYMENTS_ENABLED', 'xendit'))))),
        'gateways' => [
            'xendit' => XenditGateway::class,
            'paypal' => PayPalGateway::class,
        ],
    ],

    'brand' => [
        'name' => 'Roselover',
        'tagline' => '#SilentElegance',
        'city' => 'Semarang',
        // Kosong = tampil "ISI DARI KLIEN" / disembunyikan.
        'instagram' => env('BRAND_INSTAGRAM'),
        'tiktok' => env('BRAND_TIKTOK'),
        'shopee' => env('BRAND_SHOPEE'),
        'whatsapp' => env('BRAND_WHATSAPP'),
        'email' => env('BRAND_EMAIL'),
        'address' => env('BRAND_ADDRESS'),
    ],

    'admin_require_2fa' => (bool) env('ADMIN_REQUIRE_2FA', false),
];
