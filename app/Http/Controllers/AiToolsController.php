<?php

namespace App\Http\Controllers;

use App\Models\Artwork;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiToolsController extends Controller
{
    public function autofill(Request $request)
    {
        $data = $request->validate(['photo' => 'required|string|max:1500000']);

        return $this->ask('Lihat foto karya seni ini. Balas JSON dengan kunci: title (judul singkat bahasa Indonesia), medium (salah satu: Lukisan, Patung, Fotografi, Tekstil, Cetak seni, Instalasi), description (2 kalimat, tanpa mengarang bahan, seniman, atau sejarah), starting_price (angka rupiah bulat, perkiraan harga awal lelang karya seniman muda, antara 1000000 dan 10000000), reason (1 kalimat alasan harga).', 'image/jpeg', $data['photo']);
    }

    public function review(Artwork $artwork)
    {
        $path = (string) $artwork->image_path;
        $file = collect([storage_path('app/public/'.$path), public_path('storage/'.$path)])->first(fn ($f) => $path !== '' && is_file($f));
        abort_unless($file, 404, 'Foto karya tidak ditemukan.');

        return $this->ask("Kamu membantu kurator galeri. Nilai pengajuan ini. Judul: {$artwork->title}. Medium: {$artwork->medium}. Deskripsi: {$artwork->description}. Harga awal: Rp {$artwork->starting_price}. Balas JSON dengan kunci: score (angka 1-10 kelayakan katalog), photo (1 kalimat kualitas foto, sebutkan watermark bila ada), match (1 kalimat apakah medium dan deskripsi cocok dengan foto), check (1 kalimat hal yang perlu dicek kurator).", mime_content_type($file), base64_encode(file_get_contents($file)));
    }

    public function session(Request $request)
    {
        $theme = $request->validate(['theme' => 'nullable|string|max:150'])['theme'] ?? '';
        $karya = Artwork::doesntHave('lot')->limit(60)->get()->map(fn ($a) => "{$a->title} ({$a->medium})")->implode('; ');

        return $this->ask("Susun sesi lelang seni berbahasa Indonesia. Tema dari kurator: {$theme}. Karya yang belum masuk lot: {$karya}. Balas JSON dengan kunci: title (judul sesi), description (2 kalimat), picks (string: maksimal 5 judul dari daftar itu yang cocok, dipisah koma; kosong bila daftar kosong).");
    }

    public function admin(Request $request)
    {
        $task = $request->validate(['task' => 'required|in:laporan,pengumuman,tindakan'])['task'];
        $count = fn (string $model, string $col = 'status') => rescue(fn () => $model::selectRaw("$col as k, count(*) as n")->groupBy($col)->pluck('n', 'k')->all(), [], false);
        $data = json_encode([
            'karya' => $count(Artwork::class),
            'sesi' => $count(\App\Models\AuctionSession::class),
            'lot' => $count(\App\Models\Lot::class),
            'pembayaran' => $count(\App\Models\Payment::class),
            'pesanan' => $count(\App\Models\Order::class),
            'pengguna' => $count(\App\Models\User::class, 'role'),
        ]);
        $want = [
            'laporan' => 'catatan laporan ringkas kondisi galeri',
            'pengumuman' => 'draf pengumuman lelang untuk peserta',
            'tindakan' => 'daftar hal yang perlu ditindaklanjuti admin, urut dari yang paling mendesak',
        ][$task];

        return $this->ask("Tulis $want dalam bahasa Indonesia, teks biasa tanpa markdown, maksimal 150 kata. Pakai hanya angka dari data ini, jangan mengarang: $data. Balas JSON dengan kunci: text.");
    }

    private function ask(string $prompt, ?string $mime = null, ?string $image = null)
    {
        try {
            $res = Http::timeout(9)->retry(3, 1500, fn ($e) => $e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() === 503, false)->withHeaders(['x-goog-api-key' => config('gemini.key')])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.config('gemini.model').':generateContent', [
                    'contents' => [['parts' => array_merge([['text' => $prompt]], $image ? [['inline_data' => ['mime_type' => $mime, 'data' => $image]]] : [])]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Layanan AI tidak terjangkau.'], 502);
        }

        $json = json_decode(collect($res->json('candidates.0.content.parts', []))->reject(fn ($p) => ! empty($p['thought']))->pluck('text')->implode(''), true);

        return is_array($json) ? response()->json($json) : response()->json(['error' => 'AI gagal (kode '.$res->status().'). Coba lagi.'], 502);
    }
}
