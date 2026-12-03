# Roselover — storefront headless WooCommerce

Laravel 13 + Inertia + React (tanpa SSR) sebagai storefront & checkout; WordPress + WooCommerce sebagai
backend katalog dan pesanan. Semua konten masih placeholder dan pembayaran dalam mode test.

## Status (2026-12-03)

| Fase | Status |
|---|---|
| 0–1 Recon, WordPress + WooCommerce | selesai |
| 2–3 Scaffold, katalog, SEO | selesai |
| 4 Cart, checkout, spike | kode selesai; **gerbang belum lolos**: belum ada pembayaran yang diuji dengan penyedia asli |
| 5 PayPal | kode selesai, hanya diuji dengan respons tiruan; **belum diuji di sandbox** |
| 6 Pengiriman | Tahap A (tabel zona/berat, resi manual) selesai, tarif masih PLACEHOLDER; Tahap B (API FedEx) kerangka saja |
| 7–12 Bahasa & mata uang (verifikasi), akun & poin, dashboard admin lengkap, BigSeller, hardening, dokumentasi akhir | belum |

Klien adalah usaha perorangan: kurir utama FedEx, gateway pembayaran dapat diganti (`PAYMENTS_ENABLED`).

Detail: [`SETUP-LOG.md`](SETUP-LOG.md), [`docs/SPIKE-CHECKOUT.md`](docs/SPIKE-CHECKOUT.md),
[`docs/GATEWAY-PERORANGAN.md`](docs/GATEWAY-PERORANGAN.md), [`docs/PENGIRIMAN.md`](docs/PENGIRIMAN.md),
[`TODO-KLIEN.md`](TODO-KLIEN.md).

## Menjalankan lokal

Butuh Docker, PHP 8.4 (ekstensi `intl`), Composer, Node 22.

```bash
bash scripts/setup-wp.sh                    # WordPress di :8080, membuat .env berisi secret acak
cd app && composer install && npm install
cd .. && bash scripts/setup-app.sh          # isi app/.env, migrasi
bash scripts/setup-wp.sh                    # tulis ulang Consumer Key bila app/.env baru dibuat
cd app && npm run build
php artisan serve                           # :8000
php artisan queue:work                      # terminal kedua
php artisan test
# cron produksi: php artisan schedule:run tiap menit
```

## Peta kode

- `app/app/Services/WooCommerce/` — klien REST, DTO, katalog ber-cache
- `app/app/Services/Shop/` — keranjang, checkout, status pesanan
- `app/app/Services/Payments/` — antarmuka `PaymentGateway`, Xendit, PayPal; webhook `/webhooks/{gateway}`
- `app/app/Services/Shipping/` — antarmuka kurir; `app/app/Http/Controllers/Admin/` — resi manual
- `backend-wp/` — mu-plugin, theme kosong, skrip konfigurasi WordPress
