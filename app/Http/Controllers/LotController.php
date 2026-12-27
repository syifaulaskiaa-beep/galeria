<?php

namespace App\Http\Controllers;

use App\Exceptions\BidRejected;
use App\Models\Lot;
use App\Models\Registration;
use App\Services\BiddingService;
use Illuminate\Http\Request;

class LotController extends Controller
{
    public function show(Lot $lot)
    {
        abort_unless($lot->session->isPublic(), 404);
        $lot->load('artwork.artist', 'session');

        $registration = auth()->check()
            ? Registration::where('auction_session_id', $lot->auction_session_id)->where('user_id', auth()->id())->first()
            : null;

        return view('pages.lot', ['lot' => $lot, 'registration' => $registration, 'state' => $this->state($lot)]);
    }

    /** Dipanggil berkala oleh ruang lelang untuk memperbarui harga, hitung mundur, dan riwayat tawaran. */
    public function state(Lot $lot)
    {
        $lot->refresh();
        $paddles = Registration::where('auction_session_id', $lot->auction_session_id)->pluck('paddle_number', 'user_id');

        $bids = $lot->bids()->limit(12)->get()->map(fn ($b) => [
            'paddle' => $paddles[$b->user_id] ?? null,
            'amount' => $b->amount,
            'auto' => $b->is_auto,
            'at' => $b->created_at->format('H:i:s'),
        ]);

        $userId = auth()->id();

        return response()->json([
            'status' => $lot->status,
            'open' => $lot->isOpen(),
            'current_price' => $lot->current_price ?: $lot->starting_price,
            'has_bids' => $lot->highest_bidder_id !== null,
            'minimum_bid' => $lot->minimumBid(),
            'increment' => $lot->bidStep(),
            'reserve_met' => $lot->reserveMet(),
            'closes_at' => $lot->closes_at->toIso8601String(),
            'server_now' => now()->toIso8601String(),
            'extended_count' => $lot->extended_count,
            'leading_paddle' => $lot->highest_bidder_id ? ($paddles[$lot->highest_bidder_id] ?? null) : null,
            'you_leading' => $userId && $lot->highest_bidder_id === $userId,
            'my_auto_max' => $userId ? $lot->autoBids()->where('user_id', $userId)->value('max_amount') : null,
            'final_price' => $lot->final_price,
            'bids' => $bids,
        ]);
    }

    public function bid(Request $request, Lot $lot, BiddingService $service)
    {
        $data = $request->validate(['amount' => 'required|integer|min:1']);

        try {
            $service->placeBid($lot, $request->user(), (int) $data['amount']);
        } catch (BidRejected $e) {
            return $this->reply($request, $lot, false, $e->getMessage());
        }

        return $this->reply($request, $lot, true, 'Tawaran Anda tercatat.');
    }

    public function autoBid(Request $request, Lot $lot, BiddingService $service)
    {
        $data = $request->validate(['max_amount' => 'required|integer|min:1']);

        try {
            $service->setAutoBid($lot, $request->user(), (int) $data['max_amount']);
        } catch (BidRejected $e) {
            return $this->reply($request, $lot, false, $e->getMessage());
        }

        return $this->reply($request, $lot, true, 'Auto-bid aktif sampai batas yang Anda tetapkan.');
    }

    private function reply(Request $request, Lot $lot, bool $ok, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'status' : 'error', $message);
    }
}
