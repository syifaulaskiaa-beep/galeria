<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Lot;
use App\Models\Order;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;

class LotCloser
{
    /** Buka lot yang jadwalnya sudah tiba. Mengembalikan jumlah lot yang dibuka. */
    public function openDue(): int
    {
        $opened = 0;
        Lot::where('status', 'pending')->where('opens_at', '<=', now())
            ->whereHas('session', fn ($q) => $q->whereIn('status', ['scheduled', 'live']))
            ->get()->each(function (Lot $lot) use (&$opened) {
                $lot->update(['status' => 'open']);
                $lot->session()->where('status', 'scheduled')->update(['status' => 'live']);
                AuditLog::record('lot.opened', $lot, [], null);
                $opened++;
            });

        return $opened;
    }

    /** Tutup lot yang waktunya habis. Mengembalikan jumlah lot yang ditutup. */
    public function closeDue(): int
    {
        $closed = 0;
        Lot::where('status', 'open')->where('closes_at', '<=', now())->pluck('id')->each(function ($id) use (&$closed) {
            if ($this->close($id)) {
                $closed++;
            }
        });

        $this->finishSessions();

        return $closed;
    }

    public function close(int $lotId): bool
    {
        return DB::transaction(function () use ($lotId) {
            $lot = Lot::whereKey($lotId)->lockForUpdate()->first();

            // Idempoten: lot yang sudah ditutup atau diperpanjang anti-sniping tidak diproses ulang.
            if (! $lot || $lot->status !== 'open' || now()->lt($lot->closes_at)) {
                return false;
            }

            if ($lot->reserveMet()) {
                $lot->update(['status' => 'sold', 'winner_id' => $lot->highest_bidder_id, 'final_price' => $lot->current_price]);
                $lot->artwork->update(['status' => 'sold']);
                app(OrderService::class)->createFor($lot);
                AuditLog::record('lot.sold', $lot, ['price' => $lot->current_price], null);
            } else {
                $lot->update(['status' => 'unsold']);
                $lot->artwork->update(['status' => 'unsold']);
                AuditLog::record('lot.unsold', $lot, ['price' => $lot->current_price, 'reserve' => $lot->reserve_price], null);
            }

            return true;
        });
    }

    /** Sesi ditutup bila semua lot selesai; deposit peserta yang tidak menang dikembalikan. */
    private function finishSessions(): void
    {
        \App\Models\AuctionSession::where('status', 'live')->get()->each(function ($session) {
            if ($session->lots()->whereIn('status', ['pending', 'open'])->exists()) {
                return;
            }

            DB::transaction(function () use ($session) {
                $winners = $session->lots()->whereNotNull('winner_id')->pluck('winner_id')->all();
                Registration::where('auction_session_id', $session->id)->where('status', 'active')
                    ->get()->each(function (Registration $r) use ($winners) {
                        $r->update(['status' => in_array($r->user_id, $winners, true) ? 'applied' : 'refunded']);
                    });
                $session->update(['status' => 'closed']);
                AuditLog::record('session.closed', $session, [], null);
            });
        });
    }
}
