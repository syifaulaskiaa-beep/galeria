<?php

namespace Database\Seeders;

use App\Models\Artwork;
use App\Models\AuctionSession;
use App\Models\Lot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class TambahKaryaSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            'Lukisan' => ['lukisan', [
                'Perempuan dan Bulan Emas',
                'Anak Rusa di Berkas Cahaya',
                'Harimau dalam Pusaran Emas',
                'Kuda Putih Berlari',
                'Rusa Jantan Bertanduk',
                'Elang di Atas Pegunungan',
                'Senja di Teras Pantai',
                'Lilin dan Bunga Tepi Laut',
                'Pianis di Atas Ombak',
                'Gerbang Bunga Menuju Laut',
                'Mobil Klasik di Malam Purnama',
                'Kapal Layar Menerjang Badai',
            ]],
            'Patung' => ['patung', [
                'Malaikat Berselendang',
                'Penari Berkain Tipis',
                'Relief Perempuan Berambut Gelombang',
                'Relief Wajah dan Mawar',
                'Relief Kuda dan Mawar',
                'Kuda Marmer Berurat Emas',
                'Relief Empat Kuda Berlari',
                'Ukiran Gajah Akar Kayu',
                'Rajawali Perkasa',
                'Burung Phoenix Gading',
                'Sepasang Merak Kayu',
                'Merak Ukir Mengembang',
            ]],
            'Fotografi' => ['fotografi', [
                'Sungai di Lembah Hijau',
                'Angsa dan Merak di Taman Berkabut',
                'Taman Musim Semi Tepi Danau',
                'Danau di Kaki Gunung Salju',
                'Air Terjun Bertingkat',
                'Air Terjun di Sinar Pagi',
                'Air Terjun Zamrud',
                'Kelok Sungai di Padang Hijau',
                'Sungai Berliku dari Ketinggian',
                'Fajar di Kebun Teh',
                'Lorong Pohon Berbunga',
                'Air Terjun Tebing Tinggi',
            ]],
            'Tekstil' => ['tekstil', [
                'Batik Merak Merah Muda',
                'Merak Emas Biru Malam',
                'Bunga Biru Awan Emas',
                'Sulur Emas Biru Tua',
                'Batik Kawung Bunga',
                'Paisley Senja',
                'Rangkaian Bunga Klasik',
                'Brokat Mawar Antik',
                'Damask Malam',
                'Songket Marun',
                'Songket Ungu Keemasan',
                'Taman Zamrud',
            ]],
            'Cetak seni' => ['cetak-seni', [
                'Burung Kecil di Antara Daun',
                'Kuda Jingkrak Emas',
                'Kakek dan Pohon Tua',
                'Pohon Raksasa di Lembah',
                'Pegunungan di Bawah Awan',
                'Rumah di Bawah Pohon Kelapa',
                'Gunung dan Desa Berbunga',
                'Pinus di Jalan Tebing',
                'Kuil di Kaki Gunung',
                'Jalan Batu ke Desa Tua',
                'Air Terjun Rimba',
                'Kuda di Telaga Hutan',
            ]],
            'Instalasi' => ['instalasi', [
                'Menara Buku Terbuka',
                'Spiral Ranting Putih',
                'Pohon Bunga Biru',
                'Kanopi Daun Teratai',
                'Pita Bambu dan Bunga',
                'Lengkung Anyaman Berbunga',
                'Bonsai Cahaya Kipas',
                'Pohon Bunga Bercahaya',
                'Teratai Emas Merah Muda',
                'Lampu Teratai',
                'Pohon Kehidupan',
                'Pohon Dedalu Kristal',
            ]],
        ];

        $seniman = User::where('role', 'artist')->get();
        if ($seniman->isEmpty()) {
            $this->command->error('Belum ada seniman. Jalankan DatabaseSeeder dulu.');
            return;
        }

        // Dua contoh lama bergambar lukisan dikembalikan ke medium Lukisan
        Artwork::whereIn('title', ['Dua Ikan di Air Jernih', 'Sepasang Bangau'])->update(['medium' => 'Lukisan']);

        $hari = 21;
        foreach ($daftar as $medium => [$folder, $judul]) {
            $sesi = null;
            $no = 0;
            foreach ($judul as $i => $nama) {
                if (Artwork::where('title', $nama)->exists()) {
                    continue; // aman bila seeder dijalankan ulang
                }

                $src = database_path("seeders/medium/{$folder}/" . ($i + 1) . '.jpg');
                if (! is_file($src)) {
                    $this->command->warn("Foto tidak ada: {$src}");
                    continue;
                }
                $dest = "artworks/{$folder}-" . ($i + 1) . '.jpg';
                Storage::disk('public')->put($dest, file_get_contents($src));

                $mulai = now()->addDays($hari)->setTime(19, 0);
                $sesi ??= AuctionSession::create([
                    'title' => "Lelang Koleksi {$medium}",
                    'description' => "Pilihan karya {$medium} dari seniman Galeria.",
                    'preview_at' => now(), 'starts_at' => $mulai, 'status' => 'scheduled',
                ]);

                $harga = 3_000_000 + $i * 500_000;
                $karya = Artwork::create([
                    'artist_id' => $seniman[$i % $seniman->count()]->id,
                    'title' => $nama, 'medium' => $medium, 'year' => 2026, 'palette' => ($i % 5) + 1,
                    'dimensions' => '80 x 100 cm', 'image_path' => $dest,
                    'description' => "{$nama}, karya {$medium} pilihan kurator Galeria.",
                    'starting_price' => $harga, 'reserve_price' => $harga + 2_000_000, 'status' => 'in_lot',
                ]);

                $buka = $sesi->starts_at->copy()->addMinutes($no * 10);
                Lot::create([
                    'auction_session_id' => $sesi->id, 'artwork_id' => $karya->id, 'lot_number' => ++$no,
                    'starting_price' => $harga, 'reserve_price' => $harga + 2_000_000, 'current_price' => 0,
                    'opens_at' => $buka, 'closes_at' => $buka->copy()->addMinutes(30), 'status' => 'pending',
                ]);
            }
            $hari++;
            $this->command->info("{$medium}: {$no} karya ditambahkan.");
        }
    }
}
