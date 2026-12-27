<?php

namespace Database\Seeders;

use App\Models\Artwork;
use App\Models\AuctionSession;
use App\Models\Bid;
use App\Models\Lot;
use App\Models\Registration;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $mk = fn (string $name, string $email, string $role) => User::create([
            'name' => $name, 'email' => $email, 'password' => 'password', 'role' => $role,
        ]);

        $mk('Admin Galeria', 'admin@galeria.test', 'admin');
        $mk('Kurator Dewi', 'kurator@galeria.test', 'curator');
        $rani = $mk('Rani Wulandari', 'rani@galeria.test', 'artist');
        $dika = $mk('Dika Prasetya', 'dika@galeria.test', 'artist');
        $sari = $mk('Sari Maharani', 'sari@galeria.test', 'artist');
        $bayu = $mk('Bayu Kusuma', 'bayu@galeria.test', 'artist');
        $b = [
            $mk('Sarah Khan', 'sarah@galeria.test', 'bidder'),
            $mk('Ayesha Malik', 'ayesha@galeria.test', 'bidder'),
            $mk('Hira Fatima', 'hira@galeria.test', 'bidder'),
        ];

        // Gambar lukisan: taruh file di database/seeders/lukisan. Bila ada file bernama sama dengan karya
        // (mis. senja-di-lautan.jpg) dipakai itu; sisanya diambil berurutan dari file lain di folder.
        $pool = collect(glob(database_path('seeders/lukisan/*.{jpg,jpeg,png,webp}'), GLOB_BRACE))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
        $img = function (?string $name) use (&$pool): ?string {
            $src = null;
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                if ($name && is_file($f = database_path("seeders/lukisan/{$name}.{$ext}"))) {
                    $src = $f;
                    $pool = array_values(array_diff($pool, [$f]));
                    break;
                }
            }
            $src ??= array_shift($pool);
            if (! $src) {
                return null;
            }
            $dest = 'artworks/seed-'.md5($src).'.'.pathinfo($src, PATHINFO_EXTENSION);
            Storage::disk('public')->put($dest, file_get_contents($src));

            return $dest;
        };

        // 20 karya dengan gambar di database/seeders/lukisan/lukisan-01.jpg ... lukisan-20.jpg
        // [no gambar, judul, medium, tahun, seniman, harga awal, harga cadangan, deskripsi]
        $katalog = [
            1 => ['Pinus di Bukit Marmer', 'Lukisan', 2026, $rani, 6_500_000, 9_000_000, 'Pinus tua menjulang di atas batu marmer berurat emas, dengan bulan keemasan dan awan bergulung di belakangnya.'],
            2 => ['Bangau di Lembah Kabut', 'Lukisan', 2025, $dika, 5_500_000, 8_000_000, 'Seekor bangau terbang melewati dahan sakura, di bawahnya lembah berkabut, air terjun, dan paviliun tua.'],
            3 => ['Lentera di Danau Fajar', 'Lukisan', 2026, $sari, 4_800_000, 7_000_000, 'Lentera batu menyala di tepi danau yang tenang, dengan pohon sakura dan matahari pagi yang lembut.'],
            4 => ['Bulan Emas dan Sakura', 'Lukisan', 2025, $bayu, 7_000_000, 10_000_000, 'Cat tebal berlapis emas membentuk bulan purnama di balik dahan sakura putih pada latar gelap.'],
            5 => ['Pulau Bangau dan Bulan', 'Lukisan', 2026, $rani, 6_000_000, 8_500_000, 'Pohon-pohon di pulau kecil, tiga bangau putih, dan bulan besar yang terpantul di air senja.'],
            6 => ['Perahu di Danau Emas', 'Lukisan', 2025, $dika, 5_000_000, 7_500_000, 'Perahu layar sendirian di danau pegunungan, diterangi daun-daun emas dan bunga putih di tepian.'],
            7 => ['Lingkar Cahaya Pegunungan', 'Lukisan', 2026, $sari, 4_500_000, 6_500_000, 'Burung-burung terbang di bawah lingkaran cahaya, di antara puncak salju dan pepohonan musim gugur.'],
            8 => ['Senja Merah Muda di Pantai', 'Lukisan', 2025, $bayu, 5_200_000, 7_500_000, 'Langit merah muda dan ombak lembut, dengan bunga peoni yang tumbuh di sepanjang jalan pasir.'],
            9 => ['Air Terjun Sunyi', 'Lukisan', 2026, $rani, 6_800_000, 9_500_000, 'Air terjun bertingkat di antara tebing berukir, pinus hijau, dan awan yang bergulung pelan.'],
            10 => ['Bonsai di Bawah Bulan Emas', 'Lukisan', 2026, $dika, 7_500_000, 11_000_000, 'Bonsai berbatang berliku tumbuh di atas bukit batu, dengan bulan berlapis emas di belakangnya.'],
            11 => ['Merak Pastel', 'Lukisan', 2025, $sari, 4_200_000, 6_000_000, 'Merak putih mengembangkan ekor penuh mata bulu, dengan sapuan cat air merah muda, ungu, dan emas.'],
            12 => ['Dua Ikan di Air Jernih', 'Fotografi', 2026, $bayu, 3_800_000, 5_500_000, 'Ikan hitam dan ikan putih berenang saling melingkar di air dangkal yang berkilau diterpa cahaya.'],
            13 => ['Sepasang Bangau', 'Tekstil', 2025, $rani, 5_800_000, 8_000_000, 'Dua bangau terbang di antara bunga putih, disulam halus di atas kain berwarna pasir.'],
            14 => ['Angsa di Taman Istana', 'Lukisan', 2026, $dika, 5_400_000, 7_800_000, 'Sepasang angsa berhadapan di kolam teratai, dengan istana kecil, jembatan batu, dan bingkai kaca patri.'],
            15 => ['Anak Rusa di Taman Sakura', 'Lukisan', 2026, $sari, 4_600_000, 6_800_000, 'Anak rusa berbintik beristirahat di antara bunga sakura dan sinar matahari pagi yang hangat.'],
            16 => ['Burung Kecil di Dahan Sakura', 'Lukisan', 2025, $bayu, 3_500_000, 5_000_000, 'Burung kecil bertengger di dahan sakura, dilukis dengan cat minyak di atas kanvas berserat.'],
            17 => ['Kanal Berlampu', 'Lukisan', 2024, $rani, 4_000_000, 5_500_000, 'Perahu kayu di kanal tenang, jembatan batu, lampu jalan, dan bunga-bunga yang bermekaran.'],
            18 => ['Bunga di Dalam Vas', 'Lukisan', 2025, $dika, 4_400_000, 6_200_000, 'Peoni krem dan merah tua dalam vas hijau, dengan kain bersulam dan lanskap danau di belakangnya.'],
            19 => ['Pegunungan Putih dan Air Terjun', 'Lukisan', 2026, $sari, 6_200_000, 8_800_000, 'Barisan puncak putih berukir dan air terjun yang turun di antara batu, di bawah bulan pucat.'],
            20 => ['Sakura dan Bulan Berukir', 'Lukisan', 2026, $bayu, 5_600_000, 8_000_000, 'Dahan sakura merah muda di depan bulan berukir, dikelilingi awan bergaris emas.'],
        ];

        $art = function (int $no, string $status) use ($katalog, $img) {
            [$t, $m, $y, $u, $start, $reserve, $desc] = $katalog[$no];

            return Artwork::create([
                'artist_id' => $u->id, 'title' => $t, 'medium' => $m, 'year' => $y, 'palette' => ($no % 5) + 1, 'dimensions' => '80 x 100 cm',
                'image_path' => $img(sprintf('lukisan-%02d', $no)),
                'description' => $desc,
                'starting_price' => $start, 'reserve_price' => $reserve, 'status' => $status,
            ]);
        };

        // Sesi yang sedang berlangsung: 4 lot
        $live = AuctionSession::create([
            'title' => 'Lelang Akhir Tahun 2026', 'description' => 'Pilihan karya kontemporer dari seniman muda Indonesia.',
            'preview_at' => now()->subDays(3), 'starts_at' => now()->subMinutes(10), 'status' => 'live',
        ]);

        foreach ([[10, 40], [6, 55], [13, 70], [5, 85]] as $i => [$no, $mins]) {
            $a = $art($no, 'in_lot');
            Lot::create([
                'auction_session_id' => $live->id, 'artwork_id' => $a->id, 'lot_number' => $i + 1,
                'starting_price' => $a->starting_price, 'reserve_price' => $a->reserve_price, 'current_price' => 0,
                'opens_at' => now()->subMinutes(5), 'closes_at' => now()->addMinutes($mins), 'status' => 'open',
            ]);
        }

        foreach ($b as $n => $user) {
            Registration::create(['auction_session_id' => $live->id, 'user_id' => $user->id, 'deposit_amount' => config('galeria.deposit'), 'status' => 'active', 'paddle_number' => $n + 1]);
        }

        // Contoh riwayat tawaran di lot 1
        $lot1 = Lot::where('lot_number', 1)->first();
        $base = $lot1->starting_price;
        foreach ([[0, $base], [1, $base + 250_000], [0, $base + 500_000]] as [$who, $amt]) {
            Bid::create(['lot_id' => $lot1->id, 'user_id' => $b[$who]->id, 'amount' => $amt]);
            $lot1->update(['current_price' => $amt, 'highest_bidder_id' => $b[$who]->id]);
        }

        // Dua sesi terjadwal: lot-nya sudah tampil di katalog dan akan dibuka otomatis oleh penjadwal
        $terjadwal = function (string $judul, string $desc, $mulai, array $nomor) use ($art) {
            $sesi = AuctionSession::create(['title' => $judul, 'description' => $desc, 'preview_at' => now(), 'starts_at' => $mulai, 'status' => 'scheduled']);
            foreach ($nomor as $i => $no) {
                $a = $art($no, 'in_lot');
                $buka = $mulai->copy()->addMinutes($i * 10);
                Lot::create([
                    'auction_session_id' => $sesi->id, 'artwork_id' => $a->id, 'lot_number' => $i + 1,
                    'starting_price' => $a->starting_price, 'reserve_price' => $a->reserve_price, 'current_price' => 0,
                    'opens_at' => $buka, 'closes_at' => $buka->copy()->addMinutes(30), 'status' => 'pending',
                ]);
            }
        };
        $terjadwal('Lelang Lanskap dan Margasatwa', 'Lanskap berkabut, air terjun, dan satwa dalam gaya timur yang tenang.', now()->addDays(2)->setTime(19, 0), [1, 2, 3, 4, 9, 19]);
        $terjadwal('Lelang Bunga dan Taman', 'Sakura, merak, angsa, dan taman bunga dari seniman pilihan kurator.', now()->addDays(7)->setTime(19, 0), [7, 8, 11, 14]);

        $terjadwal('Lelang Satwa dan Kehidupan Tenang', 'Anak rusa, burung kecil, ikan, dan rangkaian bunga dalam suasana hangat.', now()->addDays(14)->setTime(19, 0), [12, 15, 16, 18, 20]);

        // Sesi lampau: satu lot terjual dan sudah lunas (untuk contoh sertifikat)
        $past = AuctionSession::create(['title' => 'Lelang Musim Hujan 2026', 'starts_at' => now()->subDays(30), 'status' => 'closed']);
        $a = $art(17, 'sold');
        $old = Lot::create([
            'auction_session_id' => $past->id, 'artwork_id' => $a->id, 'lot_number' => 1, 'starting_price' => $a->starting_price,
            'reserve_price' => $a->reserve_price, 'current_price' => 5_750_000, 'highest_bidder_id' => $b[1]->id,
            'opens_at' => now()->subDays(30), 'closes_at' => now()->subDays(30)->addMinutes(30), 'status' => 'sold',
            'winner_id' => $b[1]->id, 'final_price' => 5_750_000,
        ]);
        Registration::create(['auction_session_id' => $past->id, 'user_id' => $b[1]->id, 'deposit_amount' => config('galeria.deposit'), 'status' => 'applied', 'paddle_number' => 1]);
        $orders = app(OrderService::class);
        $orders->markPaid($orders->createFor($old));
    }
}