# Galeria: Sistem Informasi Pameran dan Lelang Seni Real-Time

Paket ini berisi **lapisan aplikasi** Galeria (migrasi, model, service lelang, controller, route, view Blade + Tailwind 4, JS ruang lelang, seeder, test). Tempelkan ke proyek Laravel baru.

## Pasang (sekitar 10 menit)

```bash
# 1. Proyek Laravel baru (PHP 8.3, Composer, Node 20+)
composer create-project laravel/laravel galeria
cd galeria

# 2. Paket pembuat QR sertifikat
composer require bacon/bacon-qr-code

# 3. Salin isi zip ini ke folder galeria, timpa berkas yang sama
#    (bootstrap/app.php, vite.config.js, routes/console.php, app/Providers/AppServiceProvider.php ikut tertimpa)

# 4. Database: ubah .env (MySQL) lalu tambahkan baris di bawah
#    GALERIA_DEPOSIT=1000000
#    GALERIA_GATEWAY_SECRET=isi-rahasia-panjang-acak
php artisan key:generate
php artisan migrate --seed
php artisan storage:link

# 5. Aset dan server
npm install
npm run dev            # terminal 1
php artisan serve      # terminal 2
php artisan schedule:work   # terminal 3: membuka/menutup lot tiap menit

# 6. Uji
php artisan test
```

## Akun contoh (kata sandi `password`)
| Peran | Email |
|---|---|
| Admin | admin@galeria.test |
| Kurator | kurator@galeria.test |
| Seniman | rani@galeria.test |
| Penawar | sarah@galeria.test, ayesha@galeria.test, hira@galeria.test |

Seeder membuat sesi yang sedang berlangsung dengan 4 lot terbuka (penawar sudah punya nomor paddle), 2 karya menunggu kurasi, dan satu pesanan lunas lengkap dengan sertifikat.

## Cara mencoba alur lengkap
1. Masuk sebagai **Sarah**, buka lot, tawar, aktifkan auto-bid. Buka jendela lain sebagai **Ayesha** dan tawar; harga di kedua jendela berubah tanpa memuat ulang.
2. Tawar saat sisa waktu < 2 menit untuk melihat **anti-sniping** (waktu +2 menit).
3. Ubah `closes_at` sebuah lot ke masa lalu (atau tunggu), jalankan `php artisan galeria:process`: lot ditutup, pemenang mendapat pesanan.
4. Pemenang membuka **Pesanan**, bayar lewat halaman gateway simulasi, sertifikat QR terbit. Pindai QR atau buka `/verifikasi/{kode}`.
5. Masuk sebagai **kurator** untuk menyetujui karya dan menyusun sesi/lot; sebagai **admin** untuk bagi hasil, peran pengguna, dan audit log.

## Fitur dan letak kodenya
| Fitur | Berkas |
|---|---|
| Tawaran, auto-bid, anti-sniping, `lockForUpdate` | `app/Services/BiddingService.php` |
| Penutupan lot otomatis, reserve price, refund deposit | `app/Services/LotCloser.php`, `app/Console/Commands/ProcessLots.php`, `routes/console.php` |
| Bagi hasil 70/25/5, sertifikat, pesanan kedaluwarsa | `app/Services/OrderService.php` |
| Payment gateway + webhook bertanda tangan HMAC, idempoten | `app/Services/PaymentGateway.php`, `app/Http/Controllers/GatewayController.php` |
| Peran (Penawar, Seniman, Kurator, Admin) | `app/Http/Middleware/EnsureRole.php`, `routes/web.php` |
| Audit log | `app/Models/AuditLog.php` (dipanggil dari semua service) |
| Ruang lelang real-time | `resources/js/bid-room.js`, `LotController::state` |
| Pengaturan (deposit, jendela anti-sniping, bagi hasil, kelipatan) | `config/galeria.php` |

## Catatan desain untuk dosen/penguji
- **Konkurensi**: setiap tawaran berjalan dalam transaksi DB dan mengunci baris lot (`lockForUpdate`), sehingga tawaran serentak diproses berurutan. Uang disimpan sebagai bilangan bulat (rupiah) agar tidak ada galat pembulatan.
- **Real-time**: ruang lelang memakai polling 2 detik (tanpa layanan tambahan, mudah didemokan). Untuk skala besar, ganti dengan Laravel Reverb/WebSocket: cukup memancarkan event dari `BiddingService::record()`.
- **Gateway**: versi uji coba dengan alur yang sama seperti gateway sungguhan (tagihan, halaman bayar, webhook bertanda tangan, pemeriksaan nominal, idempoten). Untuk produksi ganti `PaymentGateway::createPayment()` dan halaman checkout dengan SDK Midtrans/Xendit; endpoint `/webhook/payment` dan verifikasi tanda tangan tetap dipakai.
- **Privasi**: riwayat tawaran publik hanya menampilkan nomor paddle, bukan nama atau email.
- **Keamanan**: pendaftaran publik hanya boleh memilih peran penawar/seniman; kurator dan admin ditetapkan admin. Webhook tanpa tanda tangan sah ditolak (401). Percobaan masuk dan tawaran dibatasi laju.

## Keterbatasan yang jujur
- Kode ditulis dan diperiksa sintaksnya (PHP lint), tetapi **belum dijalankan** di lingkungan Laravel penuh karena paket tidak bisa dipasang saat pembuatan. Jalankan `php artisan test` dulu; bila ada galat kecil (misalnya nama kelas atau versi paket), perbaikannya biasanya satu baris.
- Foto karya yang diunggah disimpan di disk `public`; karya tanpa foto memakai ilustrasi bawaan.
