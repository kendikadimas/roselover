# Yang harus datang dari klien

Semua isian bertanda `ISI DARI KLIEN` di kode menunggu daftar ini.

## Brand
- [ ] Logo (SVG), favicon, warna brand, font (beserta lisensinya)
- [ ] Foto hero dan foto kategori
- [ ] Tagline dan teks "Tentang"
- [ ] Tautan Instagram, TikTok, Shopee, TikTok Shop
- [ ] Alamat toko Semarang, nomor WhatsApp, email layanan pelanggan, jam operasional

## Produk
- [ ] Data produk di `Template-Produk-Roselover.xlsx` (lihat `docs/IMPOR-PRODUK.md`)
- [ ] Foto produk (URL publik), berat dan dimensi kemasan
- [ ] Daftar kategori final

## Kebijakan
- [ ] Kebijakan privasi
- [ ] Kebijakan pengembalian/penukaran
- [ ] Kebijakan pengiriman (estimasi, bea cukai untuk luar negeri)
- [ ] Isi FAQ

## Akun

Persetujuan akun pihak ketiga (FedEx, PayPal, gateway pembayaran) adalah **tanggung jawab klien** dan di luar
kendali pengembang; lama atau ditolaknya persetujuan dapat mengubah jadwal integrasi.

- [x] Bentuk usaha: **perorangan**; punya NIB; NPWP pribadi
- [ ] Akun FedEx (perorangan dengan NPWP, penerimaannya belum dikonfirmasi) dan alamat pickup di Semarang
- [ ] Rate card FedEx untuk mengisi tabel ongkir
- [ ] Akun PayPal Business (pastikan perorangan bisa dan apakah pembeli bisa bayar kartu tanpa akun PayPal)
- [ ] Keputusan gateway tambahan (Midtrans/DOKU) setelah konfirmasi syarat dan kartu internasional,
      lihat `docs/GATEWAY-PERORANGAN.md`
- [ ] Tanyakan ke Xendit apakah usaha perorangan diterima (kemungkinan mensyaratkan badan hukum)
- [ ] Domain (storefront dan subdomain `cms.`), hosting, akses DNS
- [ ] Akses BigSeller
- [ ] Layanan email pengirim (SMTP)

## Aturan poin
- [ ] Berapa poin per Rp berapa belanja
- [ ] Nilai tukar 1 poin
- [ ] Masa berlaku poin, minimum/maksimum penukaran

## Pajak
- [ ] Apakah toko memungut PPN? Harga sudah termasuk pajak? Perlakuan untuk ekspor?

## Dibutuhkan segera (belum ada pembayaran yang teruji dengan penyedia asli)
- [ ] Kredensial **sandbox** PayPal: Client ID, Secret, Webhook ID. Langkah: `docs/GATEWAY-PERORANGAN.md`.
- [ ] Bila Xendit menerima perorangan: kunci **test** (secret key + webhook token). Langkah: `docs/SPIKE-CHECKOUT.md`.
