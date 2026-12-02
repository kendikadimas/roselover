<?php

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
