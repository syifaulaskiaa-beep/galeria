<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lot extends Model
{
    protected $fillable = [
        'auction_session_id', 'artwork_id', 'lot_number', 'starting_price', 'reserve_price', 'current_price',
        'highest_bidder_id', 'opens_at', 'closes_at', 'extended_count', 'status', 'winner_id', 'final_price',
    ];

    protected function casts(): array
    {
        return ['opens_at' => 'datetime', 'closes_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AuctionSession::class, 'auction_session_id');
    }

    public function artwork(): BelongsTo
    {
        return $this->belongsTo(Artwork::class);
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class)->orderByDesc('amount')->orderByDesc('id');
    }

    public function autoBids(): HasMany
    {
        return $this->hasMany(AutoBid::class);
    }

    public function highestBidder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'highest_bidder_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /** Kelipatan tawaran untuk harga saat ini. */
    public function bidStep(): int
    {
        $base = max($this->current_price, $this->starting_price);
        foreach (config('galeria.increments') as $limit => $step) {
            if ($base < $limit) {
                return $step;
            }
        }

        return 5_000_000;
    }

    /** Tawaran minimum berikutnya: harga awal bila belum ada tawaran, selain itu harga saat ini + kelipatan. */
    public function minimumBid(): int
    {
        return $this->highest_bidder_id ? $this->current_price + $this->bidStep() : $this->starting_price;
    }

    public function isOpen(): bool
    {
        return $this->status === 'open' && now()->lt($this->closes_at);
    }

    public function reserveMet(): bool
    {
        return $this->highest_bidder_id !== null && $this->current_price >= $this->reserve_price;
    }
}
