# Setup log

## Fase 0 — Recon (2026-12-03)

Tersedia: PHP 8.4.15, Composer 2.8.6, Node 22.19 / npm 11.6, Git 2.46, Docker 29.9 + Compose 5.7
(daemon awalnya mati, dinyalakan), cloudflared, ngrok. Tidak ada: `wp`, MariaDB/MySQL di PATH
(Laragon punya MySQL 8.4, tidak dipakai). Folder proyek kosong.

**Cara menjalankan lokal:** WordPress + MariaDB di Docker Compose; Laravel native di host
(`php artisan serve`, port 8000). Alasan: versi DB/WordPress sama dengan target produksi dan tidak
mengubah instalasi Laragon; Laravel di host menghindari lambatnya bind mount Docker di Windows.
Redis tidak dipakai (cache dan queue database, sesuai server terbatas).

Port: WordPress 8080, Laravel 8000, MariaDB 3307 (semua hanya 127.0.0.1).

Branch kerja: `fondasi`. Volume Docker (`roselover_db_data`, `roselover_wp_data`) berada di penyimpanan
Docker, di luar folder proyek.


## Fase 1 — WordPress + WooCommerce (2026-12-03)

`bash scripts/setup-wp.sh` (idempoten). Versi dan isi: `backend-wp/README.md`.

Keputusan:
- Pembatasan login memakai plugin gratis *Limit Login Attempts Reloaded* (aktif dipelihara), bukan kode sendiri.
- `wpcron` (kontainer) menggantikan cron sistem agar webhook (Action Scheduler) terkirim.
- Basic Auth tanpa HTTPS dan webhook ke port 8000 hanya diizinkan saat `WP_ENVIRONMENT_TYPE=local`.
- PHP `memory_limit=512M` (128M habis saat menjalankan konfigurasi via WP-CLI).
- Foto produk DUMMY dibuat dengan GD, bukan diambil dari internet.
- Pajak nonaktif → pertanyaan klien.

Verifikasi:
- `GET /wp-json/wc/v3/products` dengan key → 200, 3 produk (sederhana, variabel 6 variasi, stok 2). Tanpa key → 401.
- `/`, `/shop/` → 302 ke `http://localhost:8000/`; `/xmlrpc.php` → 403; `/wp-login.php`, `/wp-json/` → 200;
  `/wp-json/wp/v2/users` anonim → 404.
- HPOS aktif (`wp wc hpos status`), mata uang IDR.
- Webhook `product.updated` diterima penerima sementara (`php -S 127.0.0.1:8000`) dengan
  `X-WC-Webhook-Signature` valid. Ping pembuatan webhook tidak bertanda tangan.
  Diuji ulang dengan Laravel di Fase 2.

## Fase 2 — Scaffold Laravel + Inertia React (2026-12-03)

Starter kit resmi `laravel/react-starter-kit` (`dev-main`; rilis tag terakhir di Packagist masih Laravel 12).
Hasil: Laravel 13, Inertia 3, React 19, TypeScript strict, Tailwind 4, shadcn/ui, Fortify (2FA & passkeys).
`bash scripts/setup-app.sh` mengisi `app/.env` dan menjalankan migrasi.

Keputusan:
- **Tanpa SSR**: `config/inertia.php` `ssr.enabled=false`, `inertia({ ssr: false })`, skrip `build:ssr` dihapus.
- `app/Services/WooCommerce/`: klien HTTP (timeout, retry hanya GET), DTO, `Catalog` ber-cache database.
  TTL pengaman 600 dtk; webhook `product.*` mengganti versi cache. Yang di-cache array mentah.
- HTML deskripsi produk disaring `symfony/html-sanitizer` 8.x (menulis sanitizer sendiri berisiko XSS).
- Mode gelap dan halaman starter yang tidak dipakai dihapus. Design token di `resources/css/app.css`.
- `CA_BUNDLE`: `php.ini` mesin ini menunjuk `curl.cainfo` ke file proyek lain yang sudah tidak ada.
  `php.ini` tidak diubah (di luar folder proyek).
- Shim HTTPS lokal dipersempit ke tahap autentikasi (sebelumnya URL gambar menjadi `https://localhost:8080`).

Verifikasi: `php artisan test` 44/44; webhook asli `product.updated` diterima Laravel, tercatat di
`webhook_events`, versi cache berganti; request katalog ter-cache tidak memanggil WooCommerce;
`npm run build` tanpa folder `bootstrap/ssr`.

## Fase 3 — Katalog, produk, SEO (2026-12-03)

Di-commit bersama Fase 2 karena keduanya saling bergantung. Dua bahasa dan kurs sudah ditanam di sini
(diverifikasi di Fase 7).

Keputusan: filter/urut/paginasi dilakukan di PHP atas katalog ber-cache (cukup untuk ratusan produk).
Meta, canonical, hreflang, OG/Twitter, JSON-LD dirender di `app.blade.php`. `robots.txt` & `sitemap.xml` dinamis;
`SEO_INDEXABLE=false` → `noindex` (meta + header) dan `Disallow: /`.

Verifikasi:
- `curl` (tanpa JS) halaman produk: title, description, canonical, hreflang, og:image, JSON-LD dengan harga,
  SKU, ketersediaan per variasi. Produk tak ada → 404. Consumer key/secret tidak ada di HTML.
- Browser (iframe 360 / 768 / 1280 px) di `/`, `/katalog`, produk, `/en/tentang`: tanpa scroll horizontal,
  tanpa target < 44px, semua gambar punya width/height, tidak ada gambar rusak.

## Fase 4 — Cart, checkout, spike Xendit (2026-12-03)

**Status gerbang: BELUM LOLOS PENUH** — kartu test Xendit belum diuji (tidak ada kunci test).
Detail, bukti, dan cara menyelesaikan: `docs/SPIKE-CHECKOUT.md`.

Keputusan:
- Xendit Payment Session `PAYMENT_LINK` + `CARDS`, tagihan IDR.
- Keranjang hanya menyimpan id & jumlah. Total dihitung satu fungsi (`Checkout::totals`); `expected_total` dari
  browser hanya untuk mendeteksi perubahan, tidak pernah dipakai sebagai harga.
- Pesanan WooCommerce selalu IDR; mata uang/jumlah tagihan dan kurs disimpan di mirror dan meta `_charge_*`.
- Email pelanggan dikirim Laravel (ID/EN); email pelanggan WooCommerce dimatikan agar tidak dobel.
- Webhook: verifikasi → catat unik + antrekan dalam satu transaksi → job idempoten (`ProcessWebhook`).
- `ShippingRateProvider` + tarif flat PLACEHOLDER sudah dibuat di sini (dibahas di Fase 6).

Verifikasi: `php artisan test` 60/60; pesanan nyata #22 di WooCommerce (lihat spike). Pesanan uji dibatalkan.

## Perubahan arah (3 Des 2026)

**Alasan:** klien ternyata usaha perorangan (NIB dan NPWP pribadi, bukan PT/CV). DHL Express mensyaratkan
badan hukum; Xendit kemungkinan juga (belum dikonfirmasi).

**Keputusan:**
- FedEx jadi jalur kurir utama; DHL hanya kerangka kosong untuk klien lain.
- Pembayaran lewat antarmuka `PaymentGateway`; PayPal (sandbox) ditambahkan. Midtrans/DOKU menunggu keputusan.
- Pengiriman dua tahap: A tanpa API (bisa go-live setelah tarif diisi), B setelah akun FedEx jadi.

**Keputusan teknis saat pengerjaan:**
- `payments.provider` **diganti** `payments.gateway` lewat migrasi baru (dua kolom searti akan bisa berbeda).
- Gateway nonaktif ditolak untuk pembayaran baru, tetapi webhooknya tetap diterima bila terverifikasi,
  supaya pembayaran yang sedang berjalan tidak hilang.
- PayPal menagih USD; capture hanya selama pesanan `pending` dan reservasi stok (60 menit) masih berlaku.
- Pembayaran yang sama dilaporkan dua kali (capture lalu webhook) tidak dianggap bayar ganda.
- Resi diisi → status `completed` (WooCommerce tidak punya status "dikirim").
- Peran admin hanya diberikan lewat `php artisan admin:grant`.
- 5 error phpstan dari fase 2-4 diperbaiki dulu supaya bisa jadi gerbang pre-commit.

**Verifikasi:** `php artisan test` 97/97 (sebelumnya 60/60), phpstan 0 error, pint, `npm run build`.
Migrasi baru sudah dijalankan di MariaDB lokal. **Belum** dicek di browser dan belum diuji terhadap
PayPal, Xendit, atau FedEx asli.
