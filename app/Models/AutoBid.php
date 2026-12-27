<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoBid extends Model
{
    protected $fillable = ['lot_id', 'user_id', 'max_amount'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
