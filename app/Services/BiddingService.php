<?php

namespace App\Services;

use App\Exceptions\BidRejected;
use App\Models\AuditLog;
use App\Models\AutoBid;
use App\Models\Bid;
use App\Models\Lot;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Inti lelang. Setiap operasi berjalan di dalam transaksi dan mengunci baris lot (lockForUpdate)
 * sehingga dua tawaran yang masuk bersamaan diproses berurutan dan tidak ada yang tertimpa.
 */
class BiddingService
{
    /** Tawaran manual. */
    public function placeBid(Lot $lot, User $user, int $amount): Bid
    {
        return DB::transaction(function () use ($lot, $user, $amount) {
            $lot = $this->lock($lot);
            $this->guard($lot, $user);

            if ($lot->highest_bidder_id === $user->id) {
                throw new BidRejected('Anda sudah menjadi penawar tertinggi.');
            }

            $minimum = $lot->minimumBid();
            if ($amount < $minimum) {
                throw new BidRejected('Tawaran minimum saat ini Rp '.number_format($minimum, 0, ',', '.').'.');
            }

            $bid = $this->record($lot, $user, $amount, false);
            $this->resolveAutoBids($lot);

            return $bid;
        });
    }

    /** Pasang atau ubah auto-bid (penawaran otomatis sampai batas maksimum). */
    public function setAutoBid(Lot $lot, User $user, int $max): AutoBid
    {
        return DB::transaction(function () use ($lot, $user, $max) {
            $lot = $this->lock($lot);
            $this->guard($lot, $user);

            if ($max < $lot->minimumBid()) {
                throw new BidRejected('Batas auto-bid minimal Rp '.number_format($lot->minimumBid(), 0, ',', '.').'.');
            }

            $auto = AutoBid::updateOrCreate(['lot_id' => $lot->id, 'user_id' => $user->id], ['max_amount' => $max]);

            // Bila belum memimpin, langsung tawar di harga minimum agar auto-bid aktif.
            if ($lot->highest_bidder_id !== $user->id) {
                $this->record($lot, $user, $lot->minimumBid(), true);
            }

            $this->resolveAutoBids($lot);
            AuditLog::record('autobid.set', $lot, ['max' => $max], $user->id);

            return $auto;
        });
    }

    private function lock(Lot $lot): Lot
    {
        return Lot::whereKey($lot->id)->lockForUpdate()->firstOrFail();
    }

    private function guard(Lot $lot, User $user): void
    {
        if (! $lot->isOpen()) {
            throw new BidRejected('Lot ini tidak sedang dibuka untuk penawaran.');
        }

        if ($lot->artwork->artist_id === $user->id) {
            throw new BidRejected('Seniman tidak dapat menawar karyanya sendiri.');
        }

        $registered = Registration::where('auction_session_id', $lot->auction_session_id)
            ->where('user_id', $user->id)->where('status', 'active')->exists();

        if (! $registered) {
            throw new BidRejected('Daftar dan bayar deposit terlebih dahulu untuk mendapat nomor paddle.');
        }
    }

    /** Simpan tawaran, perbarui lot, dan terapkan anti-sniping. */
    private function record(Lot $lot, User $user, int $amount, bool $auto): Bid
    {
        $bid = Bid::create(['lot_id' => $lot->id, 'user_id' => $user->id, 'amount' => $amount, 'is_auto' => $auto]);

        $lot->current_price = $amount;
        $lot->highest_bidder_id = $user->id;

        $remaining = now()->diffInSeconds($lot->closes_at, false);
        if ($remaining <= config('galeria.snipe_window')) {
            $lot->closes_at = $lot->closes_at->copy()->addSeconds(config('galeria.snipe_extension'));
            $lot->extended_count++;
            AuditLog::record('lot.extended', $lot, ['closes_at' => $lot->closes_at->toIso8601String()], $user->id);
        }

        $lot->save();
        AuditLog::record($auto ? 'bid.auto' : 'bid.placed', $lot, ['amount' => $amount], $user->id);

        return $bid;
    }

    /** Selesaikan perebutan antar auto-bid dengan aturan proxy bidding. */
    private function resolveAutoBids(Lot $lot): void
    {
        for ($i = 0; $i < 50; $i++) {
            $minimum = $lot->minimumBid();

            $rival = AutoBid::where('lot_id', $lot->id)
                ->where('user_id', '!=', $lot->highest_bidder_id)
                ->where('max_amount', '>=', $minimum)
                ->orderByDesc('max_amount')->orderBy('id')->first();

            if (! $rival) {
                return;
            }

            $leaderAuto = AutoBid::where('lot_id', $lot->id)->where('user_id', $lot->highest_bidder_id)->first();

            if (! $leaderAuto || $leaderAuto->max_amount < $minimum) {
                $this->record($lot, User::findOrFail($rival->user_id), $minimum, true);
                continue;
            }

            // Dua auto-bid saling berhadapan: yang batasnya lebih tinggi menang di satu langkah.
            // Seri dimenangkan pemimpin saat ini (lebih dulu menawar).
            $step = $lot->bidStep();
            if ($rival->max_amount > $leaderAuto->max_amount) {
                $price = min($rival->max_amount, $leaderAuto->max_amount + $step);
                $this->record($lot, User::findOrFail($rival->user_id), $price, true);
            } else {
                $price = min($leaderAuto->max_amount, $rival->max_amount + $step);
                $this->record($lot, User::findOrFail($leaderAuto->user_id), $price, true);
            }

            return;
        }
    }
}
