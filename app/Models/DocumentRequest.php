<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A signed-in buyer asking to read an island's ownership documents. The host decides, and access ends by itself. */
class DocumentRequest extends Model
{
    public const DAYS = 7;

    protected $fillable = ['island_id', 'user_id', 'status', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function open(): bool
    {
        return $this->status === 'approved' && $this->expires_at?->isFuture();
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
