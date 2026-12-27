<?php

namespace App\Http\Controllers;

use App\Models\Artwork;
use App\Models\AuctionSession;
use App\Models\Lot;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index()
    {
        $session = AuctionSession::whereIn('status', ['live', 'scheduled'])->orderBy('starts_at')->first();

        $featured = Lot::with('artwork.artist', 'session')
            ->whereIn('status', ['open', 'pending'])
            ->whereHas('session', fn ($q) => $q->whereIn('status', ['live', 'scheduled']))
            // Hanya lukisan dengan foto baru (artworks/lukisan-1.jpg dan seterusnya)
            ->whereHas('artwork', fn ($a) => $a->where('medium', 'Lukisan')->where('image_path', 'like', 'artworks/lukisan-%'))
            ->orderByRaw("case when status = 'open' then 0 else 1 end")->orderBy('closes_at')->limit(8)->get();

        // Satu foto sampul per medium, diambil dari karya medium itu sendiri (foto baru didahulukan)
        $covers = [];
        foreach (config('galeria.mediums') as $m) {
            $karya = fn () => Artwork::where('medium', $m)->whereNotNull('image_path')->orderBy('id');
            $covers[$m] = $karya()->where('image_path', 'like', 'artworks/'.Str::slug($m).'-%')->value('image_path')
                ?? $karya()->value('image_path');
        }

        return view('pages.home', ['session' => $session, 'featured' => $featured, 'covers' => $covers, 'mediums' => config('galeria.mediums')]);
    }

    public function catalog()
    {
        $lots = Lot::with('artwork.artist', 'session')
            ->whereHas('session', fn ($q) => $q->whereIn('status', ['live', 'scheduled', 'closed']))
            ->when(request('medium'), fn ($q, $m) => $q->whereHas('artwork', fn ($a) => $a->where('medium', $m)))
            ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderBy('auction_session_id', 'desc')->orderBy('lot_number')->paginate(24)->withQueryString();

        return view('pages.catalog', ['lots' => $lots, 'mediums' => config('galeria.mediums')]);
    }
}