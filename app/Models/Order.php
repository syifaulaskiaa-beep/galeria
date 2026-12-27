<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'lot_id', 'user_id', 'hammer_price', 'deposit_credit', 'amount_due', 'artist_share', 'gallery_share',
        'platform_share', 'status', 'due_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }
}
