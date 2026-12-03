# Gateway pembayaran untuk usaha perorangan

Diperiksa 3 Des 2026 dari halaman resmi penyedia. Roselover: usaha perorangan, punya NIB dan NPWP pribadi.

Status: **tertulis** = dinyatakan di halaman resmi yang dikutip. **Perlu konfirmasi** = tidak dinyatakan di
halaman yang terbaca; tanyakan ke penyedia. Tidak satu pun sudah dibuktikan lewat pendaftaran sungguhan.

## Syarat akun

| Penyedia | Perorangan | Sumber | Status verifikasi |
|---|---|---|---|
| PayPal | Halaman pendaftaran menyarankan akun Bisnis untuk yang beroperasi dengan nama perusahaan/grup, akun Personal untuk penjual kasual; meminta nama sesuai legalitas, nomor registrasi usaha, rekening bank. Kelayakan perorangan **tidak dinyatakan** | <https://www.paypal.com/id/business/open-business-account> | **Perlu konfirmasi** |
| Midtrans | "menerima pendaftaran bisnis individu". KTP; NPWP bila mengaktifkan metode selain GoPay, QRIS, transfer bank. NIB tidak disebut | <https://midtrans.com/> | Tertulis |
| DOKU | "menerima Personal, Corporate, hingga International Business". Dokumen yang diminta tidak disebut | <https://www.doku.com/> | Tertulis (akun), perlu konfirmasi (dokumen) |
| Xendit | Tidak terverifikasi (halaman harga menolak akses otomatis) | — | **Perlu konfirmasi** |

## Kartu internasional (kartu terbitan luar negeri)

| Penyedia | Temuan | Sumber | Status verifikasi |
|---|---|---|---|
| PayPal | Pembeli dari 200+ pasar. Untuk layanan kartu online (tanpa akun PayPal), tabel biaya halaman Indonesia hanya mencantumkan SG sebagai pasar penjual | <https://www.paypal.com/id/business>, <https://www.paypal.com/id/webapps/mpp/merchant-fees> | **Perlu konfirmasi** apakah pembeli bisa bayar kartu tanpa akun PayPal ke penjual Indonesia |
| Midtrans | Visa, Mastercard, JCB, Amex, UnionPay; kartu terbitan luar tidak disebut | <https://midtrans.com/id/biaya> | **Perlu konfirmasi** |
| DOKU | Visa, Mastercard, JCB, Amex; kartu terbitan luar tidak disebut | <https://www.doku.com/harga> | **Perlu konfirmasi** |
| Xendit | Dokumentasi kartu Indonesia hanya menyebut mata uang IDR | <https://docs.xendit.co/docs/id-credit-cards> | **Perlu konfirmasi** |

## Mata uang tagihan

| Penyedia | Temuan | Sumber | Status verifikasi |
|---|---|---|---|
| PayPal | REST API mendaftar 24 mata uang; **IDR tidak ada**. Aplikasi menagih **USD** | <https://developer.paypal.com/reference/currency-codes/> | Tertulis |
| Midtrans | Biaya dinyatakan dalam IDR; mata uang tagihan tidak disebut | <https://midtrans.com/id/biaya> | Perlu konfirmasi |
| DOKU | Sama | <https://www.doku.com/harga> | Perlu konfirmasi |
| Xendit | IDR (min 5.000, maks 200.000.000 untuk kartu) | <https://docs.xendit.co/docs/id-credit-cards> | Tertulis |

## Biaya (sebelum PPN bila berlaku; bisa berubah)

| Penyedia | Kartu / internasional | Sumber | Status verifikasi |
|---|---|---|---|
| PayPal | Baris "All other markets": terima internasional 4,40% + biaya tetap (USD 0,30); konversi mata uang 4,0% (Indonesia tercantum di grup Asia Pasifik) | <https://www.paypal.com/id/webapps/mpp/merchant-fees> | **Perlu konfirmasi**: Indonesia tidak disebut di baris tarifnya |
| Midtrans | 2,9% + Rp2.000; tarif khusus kartu internasional tidak disebut | <https://midtrans.com/id/biaya> | Tertulis |
| DOKU | 2,80% + Rp2.000 (Amex 3,5% + Rp2.000) | <https://www.doku.com/harga> | Tertulis |
| Xendit | Tidak terbaca | — | Perlu konfirmasi |

## Pertanyaan untuk penyedia

1. Apakah usaha perorangan (NIB + NPWP pribadi) bisa diaktifkan untuk pembayaran kartu?
2. Apakah kartu Visa/Mastercard terbitan luar negeri diterima untuk akun tersebut? Ada biaya tambahan?
3. PayPal: apakah pembeli bisa membayar dengan kartu tanpa punya akun PayPal?

Midtrans dan DOKU **belum** dimasukkan ke kode; menunggu keputusan klien. Menambahnya berarti satu kelas
`PaymentGateway` baru dan satu baris di `config/shop.php`.

## Status integrasi PayPal di aplikasi

Alur: Orders v2 `intent=CAPTURE` → pembeli menyetujui di PayPal → kembali ke `/pesanan/{uuid}/kembali` →
server melakukan capture. Webhook diverifikasi lewat `/v1/notifications/verify-webhook-signature`.
Dana tidak ditarik bila pesanan sudah tidak `pending` atau reservasi stok (60 menit) habis.

**Belum diuji pada sandbox asli** (seluruh tes memakai `Http::fake`):

- token OAuth, pembuatan order, tautan `payer-action`/`approve`, capture;
- bentuk payload webhook, terutama `custom_id` dan `supplementary_data.related_ids.order_id`;
- verifikasi tanda tangan webhook (simulator webhook PayPal tidak didukung endpoint verifikasi);
- apakah PayPal menerima `return_url` `http://localhost`;
- dokumentasi menyebut dua nama event penolakan (`DENIED` dan `DECLINED`); keduanya ditangani;
- `ORDER_ALREADY_CAPTURED` diambil dari ringkasan halaman error, bukan teks verbatim.

**Belum ditangani:** refund dan reversal (urus manual di PayPal dan WooCommerce).

### Cara menguji di sandbox

1. Developer Dashboard → Testing Tools → Sandbox Accounts: siapkan akun penjual dan pembeli.
2. Apps & Credentials (Sandbox): buat app, salin Client ID dan Secret.
3. Jalankan tunnel (`cloudflared tunnel --url http://localhost:8000`), set `APP_URL` ke URL tunnel.
4. Di app tersebut tambahkan webhook `https://<tunnel>/webhooks/paypal` untuk `PAYMENT.CAPTURE.COMPLETED`,
   `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.DECLINED`; salin Webhook ID.
5. Isi `app/.env`: `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_MODE=sandbox`,
   `PAYMENTS_ENABLED=xendit,paypal`.
6. Jalankan server dan `php artisan queue:work`, checkout dengan negara luar Indonesia.
