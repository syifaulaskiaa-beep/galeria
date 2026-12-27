<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuctionSession extends Model
{
    protected $fillable = ['title', 'description', 'preview_at', 'starts_at', 'status'];

    protected function casts(): array
    {
        return ['preview_at' => 'datetime', 'starts_at' => 'datetime'];
    }

    public function lots(): HasMany
    {
        return $this->hasMany(Lot::class)->orderBy('lot_number');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function isPublic(): bool
    {
        return in_array($this->status, ['scheduled', 'live', 'closed'], true);
    }
}
