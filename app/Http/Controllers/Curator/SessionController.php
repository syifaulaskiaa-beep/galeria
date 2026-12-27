<?php

namespace App\Http\Controllers\Curator;

use App\Http\Controllers\Controller;
use App\Models\Artwork;
use App\Models\AuctionSession;
use App\Models\AuditLog;
use App\Models\Lot;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function index()
    {
        return view('curator.sessions', [
            'sessions' => AuctionSession::withCount('lots')->orderByDesc('starts_at')->get(),
            'approved' => Artwork::where('status', 'approved')->doesntHave('lot')->with('artist')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'preview_at' => 'nullable|date',
            'starts_at' => 'required|date|after:now',
        ]);

        $session = AuctionSession::create($data + ['status' => 'draft']);
        AuditLog::record('session.created', $session);

        return back()->with('status', 'Sesi dibuat sebagai draf.');
    }

    /** Masukkan karya yang sudah disetujui ke sesi sebagai lot. Lot dibuka berurutan, selang 10 menit. */
    public function addLot(Request $request, AuctionSession $session)
    {
        abort_if($session->status === 'closed', 409, 'Sesi sudah ditutup.');

        $data = $request->validate([
            'artwork_id' => 'required|exists:artworks,id',
            'duration_minutes' => 'required|integer|min:5|max:240',
        ]);

        $artwork = Artwork::where('status', 'approved')->doesntHave('lot')->findOrFail($data['artwork_id']);

        $number = (int) $session->lots()->max('lot_number') + 1;
        $opens = $session->starts_at->copy()->addMinutes(($number - 1) * 10);

        $lot = Lot::create([
            'auction_session_id' => $session->id,
            'artwork_id' => $artwork->id,
            'lot_number' => $number,
            'starting_price' => $artwork->starting_price,
            'reserve_price' => $artwork->reserve_price,
            'current_price' => 0,
            'opens_at' => $opens,
            'closes_at' => $opens->copy()->addMinutes((int) $data['duration_minutes']),
            'status' => 'pending',
        ]);

        $artwork->update(['status' => 'in_lot']);
        AuditLog::record('lot.created', $lot, ['session' => $session->id]);

        return back()->with('status', "Lot {$number} ditambahkan.");
    }

    public function publish(AuctionSession $session)
    {
        abort_unless($session->status === 'draft', 409);

        if (! $session->lots()->exists()) {
            return back()->with('error', 'Tambahkan minimal satu lot sebelum menerbitkan sesi.');
        }

        $session->update(['status' => 'scheduled']);
        AuditLog::record('session.published', $session);

        return back()->with('status', 'Sesi diterbitkan dan terlihat oleh publik.');
    }
}