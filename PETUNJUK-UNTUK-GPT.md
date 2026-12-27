# Petunjuk untuk asisten yang mengubah tampilan

Ini berkas tampilan web **Galeria** (Laravel 13 + Blade + Tailwind CSS 4 + Vite). Tugas: ubah tampilannya agar mengikuti gambar referensi yang dilampirkan (galeri seni mewah: hero foto ruang pameran, warna bordeaux/maroon + krem + emas, tombol bulat maroon, kartu karya dengan foto, bar fitur di bawah hero, footer maroon).

## Berkas yang boleh diubah
- `resources/css/app.css` : warna (`@theme`), font, dan kelas komponen (`.btn`, `.card`, `.field`, `.arch`, `.chip`).
- `resources/views/**/*.blade.php` : markup dan kelas Tailwind.

## ATURAN KERAS (agar fungsi web tidak rusak)
1. **Jangan ubah** direktif dan variabel Blade: `@extends`, `@section`, `@foreach`, `@if`, `@auth`, `@csrf`, `@rp(...)`, `{{ ... }}`, `route('...')`. Boleh dipindah/dibungkus markup baru, tapi isinya jangan dihapus.
2. **Jangan ubah nama field form** (`name="email"`, `name="amount"`, `name="max_amount"`, `name="role"`, dst.) dan `action`/`method` form.
3. **Ruang lelang** (`resources/views/pages/lot.blade.php`) dikendalikan JavaScript lewat atribut ini. WAJIB tetap ada: `id="bid-room"`, `data-state-url`, `data-initial`, `data-price`, `data-min`, `data-leader`, `data-reserve`, `data-ext`, `data-you`, `data-countdown`, `data-status`, `data-bids`, `data-myauto`, `data-msg`, dan atribut `data-ajax` pada form tawar dan auto-bid.
4. Tampilan hanya boleh memakai Tailwind CSS 4 lewat Vite (`@vite(['resources/css/app.css','resources/js/app.js'])` di layout). Jangan tambah framework lain.
5. Jangan sentuh berkas PHP (controller, model, route). Tidak ada di paket ini.
6. Teks dalam bahasa Indonesia. Semua kartu dan harga harus tetap memakai data dari Blade (jangan diganti teks contoh).
7. Gambar karya: komponen `components/art.blade.php` menampilkan foto unggahan, atau ilustrasi bawaan bila belum ada foto. Pertahankan, boleh diberi gaya.
8. Gambar hero dan dekorasi: tidak ada foto di paket ini. Pakai gradien/CSS atau berkas gambar yang ditaruh di `public/images/` dan dipanggil dengan `asset('images/nama.jpg')`. Beri tahu nama berkas yang saya perlu siapkan.

## Hasil yang diminta
Kembalikan **berkas lengkap yang diubah** (bukan potongan), dengan path-nya, supaya bisa disalin menimpa berkas lama. Responsif untuk layar ponsel.

## Peta berkas
- `layouts/app.blade.php` : kerangka, header, footer, pesan status
- `pages/home.blade.php` : beranda
- `pages/catalog.blade.php` : katalog lot
- `pages/lot.blade.php` : ruang lelang (hati-hati, lihat aturan 3)
- `pages/session.blade.php`, `pages/checkout.blade.php`
- `components/lot-card.blade.php` : kartu lot, `components/art.blade.php` : gambar karya
- `auth/login.blade.php` (ada papan akun demo), `auth/register.blade.php`
- `artist/*`, `curator/*`, `admin/*`, `orders/*` : halaman peran
