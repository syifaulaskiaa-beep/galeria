<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Artwork extends Model
{
    protected $fillable = [
        'artist_id', 'title', 'medium', 'year', 'dimensions', 'description', 'image_path', 'palette',
        'starting_price', 'reserve_price', 'status', 'curator_note', 'curated_by',
    ];

    public const STATUS = [
        'submitted' => 'Menunggu kurasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
        'in_lot' => 'Masuk lot', 'sold' => 'Terjual', 'unsold' => 'Tidak terjual',
    ];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    public function lot(): HasOne
    {
        return $this->hasOne(Lot::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
