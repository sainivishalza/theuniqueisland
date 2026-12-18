<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IslandCalendarFeed extends Model
{
    protected $fillable = [
        'island_id', 'url', 'last_synced_at', 'last_error',
    ];

    protected function casts(): array
    {
        return ['last_synced_at' => 'datetime'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }
}
