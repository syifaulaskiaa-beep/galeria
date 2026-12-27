<?php

namespace App\Console\Commands;

use App\Models\Artwork;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PasangGambar extends Command
{
    protected $signature = 'galeria:pasang-gambar {--semua : Timpa juga foto yang diunggah seniman}';

    protected $description = 'Pasang gambar dari database/seeders/lukisan ke karya yang ada, tanpa menghapus data lain';

    public function handle(): int
    {
        $files = collect(glob(database_path('seeders/lukisan/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}'), GLOB_BRACE))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        if ($files->isEmpty()) {
            $this->error('Belum ada gambar di database/seeders/lukisan.');

            return self::FAILURE;
        }

        $artworks = Artwork::orderBy('id')
            ->when(! $this->option('semua'), fn ($q) => $q->where(fn ($w) => $w->whereNull('image_path')->orWhere('image_path', 'like', 'artworks/seed-%')))
            ->get();

        $n = 0;
        foreach ($artworks as $i => $art) {
            $src = $files->get($i);
            if (! $src) {
                break;
            }
            $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION));
            $dest = "artworks/seed-{$art->id}.{$ext}";
            Storage::disk('public')->put($dest, file_get_contents($src));
            $art->update(['image_path' => $dest]);
            $this->line(sprintf('  %-28s <- %s', $art->title, basename($src)));
            $n++;
        }

        $this->info("Selesai: {$n} karya dipasangi gambar dari {$files->count()} file.");
        if ($files->count() > $artworks->count()) {
            $this->warn('Ada '.($files->count() - $artworks->count()).' gambar yang belum terpakai (karya kurang dari gambar). Gambar itu dipakai saat ada karya baru dan perintah ini dijalankan lagi.');
        }

        return self::SUCCESS;
    }
}
