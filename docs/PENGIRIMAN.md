# Pengiriman: dua tahap, FedEx lebih dulu

DHL Express mensyaratkan badan hukum, sedangkan Roselover usaha perorangan. FedEx menjadi jalur utama.

## Tahap A (sekarang, tanpa API)

**Tarif.** Tabel zona/berat di `app/config/shop.php` → `shipping.zones`. Tiap zona punya `rates`: daftar
`['max_kg' => ..., 'rate_idr' => ...]` urut naik. Berat di atas baris terakhir ditolak di checkout.
Angka sekarang **karangan sementara**; checkout menampilkan "(PLACEHOLDER)" selama `shipping.placeholder`
bernilai `true`. Setelah rate card kurir diterima: isi tabel, ubah ke `false`.

**Mengirim pesanan.**

1. Sekali saja: daftar akun di `/register`, verifikasi email, lalu di server `php artisan admin:grant email@toko`.
2. Buka `/admin/pengiriman`. Tiap pesanan `processing` menampilkan nama, alamat, negara, berat, dimensi per
   barang, isi paket, dan nilai barang, dengan tombol **Salin data**.
3. Timbang dan ukur paket sebenarnya, buat resi di portal kurir.
4. Isi kurir, nomor resi, tanggal pickup. Pesanan menjadi `completed` di Laravel dan WooCommerce, resi ditulis
   ke meta `_tracking_courier`, `_tracking_number`, `_pickup_date`, pembeli mendapat email.
5. Salah ketik: tab "Sudah dikirim", perbaiki, simpan; email dikirim ulang.

Catatan:

- WooCommerce tidak punya status "dikirim", jadi dipakai `completed`. Bila kelak poin diberikan saat
  `completed`, artinya diberikan saat dikirim, bukan saat diterima.
- Berat dan dimensi disalin dari produk saat pesanan dibuat. Produk tanpa berat dianggap 0,5 kg; produk tanpa
  dimensi lengkap tertulis "belum diisi". Pesanan lama (sebelum fitur ini) tidak punya data tersebut.
- Meta resi terlihat di wp-admin, tetapi **belum diuji** apakah BigSeller membacanya.
- `ADMIN_REQUIRE_2FA=true` mewajibkan admin mengaktifkan 2FA.

## Tahap B (menyusul, setelah akun FedEx jadi)

Antarmuka `ShippingRateProvider`: `quote()`, `createShipment()`, `schedulePickup()`, `track()`.
Pemilihan lewat `SHIPPING_PROVIDER` (`flat` bawaan). `FedExShippingProvider` dan `DhlShippingProvider` baru
**kerangka**: semua operasi melempar "belum tersedia" dan tidak memanggil HTTP apa pun.
**Jangan set `SHIPPING_PROVIDER=fedex` atau `dhl`**: checkout akan gagal.

### Tertulis di halaman resmi FedEx (dibaca 3 Des 2026)

| Hal | Sumber |
|---|---|
| Kunci uji dan produksi dibuat per proyek di Developer Portal; produksi butuh akun pengiriman FedEx | <https://developer.fedex.com/api/en-us/get-started/shipper.html>, <https://developer.fedex.com/api/en-us/support.html> |
| Create Shipment mewajibkan nomor akun FedEx | <https://developer.fedex.com/api/en-us/catalog/ship/v1/docs.html> |
| Ship API wajib validasi label: kirim contoh cetak (min. 600 DPI) ke tim barcode FedEx sebelum produksi | <https://developer.fedex.com/api/en-us/certification/shipper.html> |
| Token OAuth berlaku satu jam | <https://developer.fedex.com/api/en-us/get-started/shipper.html> |
| Mulai 28 Feb 2027, email pengirim dan penerima wajib untuk pengiriman internasional | <https://developer.fedex.com/api/en-us/catalog/ship/v1/docs.html> |

"Tertulis" berarti ada di dokumentasi; **tidak satu pun dibuktikan dengan kunci asli**.

### Belum terbukti

- Akun FedEx bisa dibuka **perorangan di Indonesia** dengan NPWP pribadi (halaman pembukaan akun menolak
  akses otomatis; portal hanya menyebut akun "personal or business" secara umum).
- API FedEx (terutama Ship dan Pickup) tersedia untuk pengiriman **asal Indonesia**.
- Alamat endpoint OAuth, tarif, resi, pickup, dan pelacakan: belum dibaca; jangan ditebak saat implementasi.
- Pickup di Semarang, layanan yang tersedia, tarif, dan dokumen bea cukai untuk garmen.

## Saat Tahap B dikerjakan

1. Pastikan hal "belum terbukti" ke FedEx Indonesia.
2. Buat proyek di Developer Portal, ambil kunci uji, baca halaman API Authorization/Rate/Ship/Pickup/Track.
3. Isi `FedExShippingProvider`; tambah variabel kunci ke `app/.env.example` (tanpa nilai).
4. Uji di sandbox, lalu validasi label, baru ganti `SHIPPING_PROVIDER`.
