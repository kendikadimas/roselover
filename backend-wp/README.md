# Backend WordPress

WordPress hanya backend (katalog, pesanan, wp-admin untuk klien). Core, uploads, dan plugin pihak
ketiga **tidak** di-commit. Yang di-commit hanya kode kita.

## Versi

| Komponen | Versi |
|---|---|
| WordPress | 7.1.5 (image `wordpress:php8.3-apache`) |
| PHP (WordPress) | 8.3 |
| MariaDB | 11.4 |
| WooCommerce | 11.3.1 |
| Limit Login Attempts Reloaded (gratis) | 3.4.11 |

## Isi

- `mu-plugins/roselover-headless.php` — redirect frontend, matikan XML-RPC, sembunyikan daftar user REST,
  penyesuaian khusus lokal (Basic Auth tanpa HTTPS, webhook ke host).
- `theme/roselover-headless/` — theme kosong.
- `setup/configure.php` — opsi toko, API key Laravel, webhook. `setup/seed-dummy.php` — produk DUMMY.

## Menjalankan

```bash
bash scripts/setup-wp.sh      # pertama kali maupun ulang
docker compose up -d          # sehari-hari
```

wp-admin: <http://localhost:8080/wp-admin>, kredensial di `.env` root.

Ganti API key Laravel: hapus baris `WC_CONSUMER_*` di `app/.env`, jalankan lagi `setup-wp.sh`.

## Catatan

- WooCommerce **menonaktifkan webhook** setelah 5 kali gagal berturut-turut (mis. Laravel mati).
  Aktifkan lagi dengan menjalankan `setup-wp.sh`.
- Di produksi, salin `mu-plugins/` dan `theme/`, definisikan `ROSELOVER_FRONTEND_URL` di `wp-config.php`,
  dan jalankan cron sistem untuk `wp-cron.php` (lihat `docs/DEPLOY.md`).
