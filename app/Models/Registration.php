<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    protected $fillable = ['auction_session_id', 'user_id', 'deposit_amount', 'status', 'paddle_number'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AuctionSession::class, 'auction_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
