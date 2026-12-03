# Spike checkout (Fase 4)

Tanggal: 2026-12-03.

> Pembaruan setelah spike: klien usaha perorangan, jadi Xendit bukan lagi satu-satunya gateway. Kode kini
> memakai antarmuka `PaymentGateway` (`PAYMENTS_ENABLED`); lihat `GATEWAY-PERORANGAN.md`.

## Kesimpulan

**Arsitektur layak dilanjutkan. Gerbang Fase 4 BELUM lolos penuh:** pembayaran kartu test Xendit
**belum pernah dijalankan** karena belum ada akun/kunci test Xendit. Sisi Laravel ↔ WooCommerce sudah
terbukti nyata; sisi Xendit hanya sesuai dokumentasi, dengan webhook yang disimulasikan.

## Pilihan integrasi

Xendit **Payment Session**, `mode=PAYMENT_LINK` (halaman kartu di-host Xendit), `allowed_payment_channels=["CARDS"]`,
mata uang IDR. Nomor kartu tidak pernah menyentuh server kita. Invoice API (`/v2/invoices`) disebut "legacy"
di panduan migrasi Xendit, jadi tidak dipakai.

Sumber: <https://docs.xendit.co/apidocs/create-session>,
<https://docs.xendit.co/docs/migrate-to-payment-session.md>, <https://docs.xendit.co/docs/handling-webhooks>,
<https://docs.xendit.co/apidocs/quick-setup.md> (auth: secret key sebagai username Basic, password kosong).

## Yang TERBUKTI (WordPress + WooCommerce asli)

Dijalankan lewat browser pada aplikasi lokal:

| Langkah | Hasil |
|---|---|
| Tambah varian M/Hitam ke keranjang, checkout | Pesanan WooCommerce #22 `pending`, total Rp309.000 |
| Data di WooCommerce | line item + SKU, shipping line, billing/shipping, meta `_laravel_order_uuid` dan `_charge_*` |
| Stok saat `pending` | **tidak berkurang** (10) |
| Webhook Xendit **simulasi**, token salah | 401 |
| Webhook simulasi yang sama dikirim 2x (lalu 2x lagi) | satu transisi: `processing`, `date_paid` & `transaction_id` terisi, satu catatan "Stok dikurangi 10→9", satu email |
| Batalkan di WooCommerce | webhook `order.updated` asli → mirror Laravel `cancelled`, stok kembali 10 |
| Endpoint `POST https://api.xendit.co/sessions` dengan kunci palsu | 401 `INVALID_API_KEY` (endpoint & skema auth benar) |

Diuji otomatis (`php artisan test`): harga dari server, jumlah dibatasi stok, harga berubah → pesanan ditolak,
reservasi mencegah oversell, WooCommerce gagal → tidak ada pesanan yang bisa dibayar, webhook idempoten,
jumlah tidak cocok → tidak ditandai lunas, dibayar setelah batal → ditandai "perlu tindakan".

## Yang BELUM terbukti

- Pembuatan Payment Session dengan kunci test asli (bentuk request/respons hanya dari dokumentasi).
- Pembayaran kartu test di halaman Xendit.
- Webhook asli dari Xendit lewat URL publik (bentuk payload hanya dari dokumentasi).
- `locale=id` di halaman Xendit (skema menerima kode ISO 639-1; dukungan "id" tidak dinyatakan).
- Dokumentasi tidak menyediakan ID event unik; dedupe memakai `event` + `payment_session_id`.

## Cara menyelesaikan pengujian

1. Daftar akun Xendit, mode **Test**. Settings → API Keys: buat *secret key* (izin Money-in write).
2. Settings → Webhooks: salin *webhook verification token*.
3. Jalankan tunnel:
   ```bash
   cloudflared tunnel --url http://localhost:8000
   ```
4. Isi `app/.env` (jangan di-commit):
   ```
   XENDIT_SECRET_KEY=<secret key test>
   XENDIT_WEBHOOK_TOKEN=<token verifikasi>
   XENDIT_RETURN_BASE=https://<subdomain>.trycloudflare.com
   ```
5. Di dashboard Xendit, set URL webhook Payment Session (completed & expired) ke
   `https://<subdomain>.trycloudflare.com/webhooks/xendit`.
6. `php artisan config:clear`, `php artisan serve`, `php artisan queue:work`.
7. Checkout, bayar dengan kartu test dari
   <https://docs.xendit.co/docs/cards-simulate-card-scenarios.md> (mis. `4000000000001000`, kedaluwarsa masa depan,
   CVV apa saja).
8. Lulus bila: pesanan `processing` di Laravel **dan** wp-admin, dan "resend" webhook dari dashboard tidak
   mengubah apa pun lagi.

## Stok dan oversell

- WooCommerce mengurangi stok saat status menjadi `processing`/`completed`/`on-hold`, dan mengembalikannya saat
  `cancelled`/`pending`. Pesanan REST berstatus `pending` **tidak** menahan stok dan tidak dibatalkan otomatis
  oleh WooCommerce.
- Karena itu Laravel menahan stok sendiri: stok tersedia = stok WooCommerce − jumlah di pesanan pending
  lokal berumur < 60 menit. Pembuatan pesanan diserialkan dengan satu kunci.
- Pembayaran hanya bisa dimulai 30 menit pertama (sesi Xendit berlaku 30 menit), dan pesanan pending dibatalkan
  setelah 120 menit (`orders:cancel-expired`, butuh cron).

**Keterbatasan:** pembelian di Shopee/TikTok/toko offline (lewat BigSeller) yang terjadi di sela checkout dan
pembayaran tetap bisa membuat stok minus. WooCommerce mengizinkannya; admin perlu menangani.

Bila respons `POST /orders` hilang setelah WooCommerce sempat membuat pesanan, mirror ditandai `failed` +
"perlu tindakan"; cek pesanan pending yatim di wp-admin. POST sengaja tidak diulang otomatis.

## Rekomendasi

Lanjutkan arsitektur ini. Fitur fase berikutnya tidak bergantung pada detail Xendit, tetapi **jangan go-live
sebelum langkah di atas lulus**; bila bentuk payload asli berbeda, perbaikannya terbatas di
`Services/Payments/XenditGateway.php`.
