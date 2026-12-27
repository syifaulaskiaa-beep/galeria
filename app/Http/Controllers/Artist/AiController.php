<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'medium' => 'required|string|max:40',
            'photo' => 'nullable|string|max:1500000',
        ]);

        if (! config('gemini.key')) {
            return response()->json(['error' => 'GEMINI_API_KEY belum diisi di .env.'], 500);
        }

        $parts = [['text' => "Tulis deskripsi karya seni untuk katalog lelang, dalam bahasa Indonesia, 2-3 kalimat, maksimal 60 kata, tanpa judul dan tanpa tanda bintang. Jangan mengarang nama seniman, sejarah, bahan, atau harga. Judul: {$data['title']}. Medium: {$data['medium']}."]];
        if (! empty($data['photo'])) {
            $parts[] = ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => $data['photo']]];
        }

        try {
            $res = Http::timeout(8)->retry(3, 1500, fn ($e) => $e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() === 503, false)->withHeaders(['x-goog-api-key' => config('gemini.key')])
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.config('gemini.model').':generateContent', [
                    'contents' => [['parts' => $parts]],
                ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'Server tidak bisa menghubungi layanan AI.'], 502);
        }

        $text = trim(collect($res->json('candidates.0.content.parts', []))->reject(fn ($p) => ! empty($p['thought']))->pluck('text')->implode(''));

        if (! $res->successful() || $text === '') {
            return response()->json(['error' => 'AI gagal (kode '.$res->status().'): '.$res->json('error.message', 'tidak ada jawaban')], 502);
        }

        return response()->json(['description' => $text]);
    }
}
