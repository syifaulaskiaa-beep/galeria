<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Lot;
use App\Models\Order;
use App\Models\Registration;
use Illuminate\Support\Str;

class OrderService
{
    /** Hitung bagi hasil; sisa pembulatan masuk ke platform agar jumlahnya selalu tepat. */
    public function split(int $price): array
    {
        $s = config('galeria.split');
        $artist = intdiv($price * $s['artist'], 100);
        $gallery = intdiv($price * $s['gallery'], 100);

        return [$artist, $gallery, $price - $artist - $gallery];
    }

    public function createFor(Lot $lot): Order
    {
        [$artist, $gallery, $platform] = $this->split($lot->final_price);

        $deposit = (int) Registration::where('auction_session_id', $lot->auction_session_id)
            ->where('user_id', $lot->winner_id)->value('deposit_amount');
        $credit = min($deposit, $lot->final_price);

        $order = Order::create([
            'lot_id' => $lot->id,
            'user_id' => $lot->winner_id,
            'hammer_price' => $lot->final_price,
            'deposit_credit' => $credit,
            'amount_due' => $lot->final_price - $credit,
            'artist_share' => $artist,
            'gallery_share' => $gallery,
            'platform_share' => $platform,
            'status' => 'pending',
            'due_at' => now()->addHours(config('galeria.order_due_hours')),
        ]);

        AuditLog::record('order.created', $order, ['amount_due' => $order->amount_due], null);

        return $order;
    }

    public function markPaid(Order $order): Order
    {
        if ($order->status === 'paid') {
            return $order;
        }

        $order->update(['status' => 'paid', 'paid_at' => now()]);

        Certificate::firstOrCreate(['order_id' => $order->id], [
            'code' => Str::upper(Str::random(12)),
            'issued_at' => now(),
        ]);

        AuditLog::record('order.paid', $order, [], $order->user_id);

        return $order;
    }

    /** Pesanan melewati batas bayar: dibatalkan dan karya ditandai tidak terjual. */
    public function expireOverdue(): int
    {
        $count = 0;
        Order::where('status', 'pending')->where('due_at', '<', now())
            // Pesanan yang buktinya sedang diperiksa Admin tidak dibatalkan.
            ->whereNotIn('id', \App\Models\Payment::where('type', 'order')->where('status', 'review')->pluck('payable_id'))->get()->each(function (Order $o) use (&$count) {
            $o->update(['status' => 'expired']);
            $o->lot->artwork->update(['status' => 'unsold']);
            AuditLog::record('order.expired', $o, [], null);
            $count++;
        });

        return $count;
    }
}
