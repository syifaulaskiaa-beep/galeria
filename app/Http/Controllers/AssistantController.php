<?php

namespace App\Http\Controllers;

use App\Models\Lot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AssistantController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'message' => 'required|string|max:500',
            'history' => 'nullable|array|max:6',
            'history.*.role' => 'required|in:user,model',
            'history.*.text' => 'required|string|max:2000',
            'lot_id' => 'nullable|integer',
            'photo' => 'nullable|string|max:1500000',
        ]);

        $line = fn (Lot $l) => "/lot/{$l->id} | {$l->artwork->title} | {$l->artwork->medium} | Rp ".number_format($l->current_price ?: $l->starting_price, 0, ',', '.')." | {$l->status}";
        $katalog = Lot::with('artwork')->whereIn('status', ['open', 'pending'])->limit(120)->get()->map($line)->implode("\n");

        $system = 'Kamu asisten Galeria, web pameran dan lelang seni. Jawab singkat (maksimal 120 kata), ramah, tanpa markdown, dalam bahasa yang dipakai penanya. '
            .'Peran pengguna: '.($request->user()->role ?? 'pengunjung').'. '
            .'Aturan: peserta mendaftar sesi dan membayar deposit Rp '.number_format((int) config('galeria.deposit'), 0, ',', '.').' lalu mendapat nomor paddle; tawaran di menit terakhir memperpanjang waktu 2 menit; di bawah harga cadangan lot tidak terjual; sertifikat QR terbit setelah lunas; bagi hasil 70% seniman, 25% galeri, 5% platform; seniman mengajukan karya lalu dikurasi kurator. '
            .'Kamu boleh membantu: mencari dan merekomendasikan karya sesuai selera atau anggaran, membandingkan, menjelaskan karya, strategi menawar, saran judul dan harga untuk seniman, kriteria kurasi untuk kurator, draf pengumuman untuk admin. '
            .'Saat menyebut karya, sertakan alamat /lot/angka persis dari daftar. Jangan mengarang karya, harga, atau aturan; bila tidak tahu, katakan. Status: open = sedang berlangsung, pending = terjadwal.'
            ."\nDaftar lot:\n".$katalog;

        if (! empty($data['lot_id']) && $lot = Lot::with('artwork')->find($data['lot_id'])) {
            $system .= "\nPengguna sedang membuka: ".$line($lot).' | '.$lot->artwork->description;
        }

        $contents = collect($data['history'] ?? [])->map(fn ($h) => ['role' => $h['role'], 'parts' => [['text' => $h['text']]]])->all();
        $parts = [['text' => $data['message']]];
        if (! empty($data['photo'])) {
            $parts[] = ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => $data['photo']]];
        }
        $contents[] = ['role' => 'user', 'parts' => $parts];

        try {
            $res = Http::timeout(9)->retry(3, 1500, fn ($e) => $e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() === 503, false)->withHeaders(['x-goog-api-key' => config('gemini.key')])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.config('gemini.model').':generateContent', [
                    'system_instruction' => ['parts' => [['text' => $system]]],
                    'contents' => $contents,
                ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Layanan AI tidak terjangkau. Coba lagi.'], 502);
        }

        $text = trim(collect($res->json('candidates.0.content.parts', []))->reject(fn ($p) => ! empty($p['thought']))->pluck('text')->implode(''));

        return $text === ''
            ? response()->json(['error' => 'AI sedang sibuk (kode '.$res->status().'). Coba sebentar lagi.'], 502)
            : response()->json(['reply' => $text]);
    }
}
