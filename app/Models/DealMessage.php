<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One message in a deal's private chat. Plain text only: it is never shown as HTML. */
class DealMessage extends Model
{
    public const ROLES = ['buyer' => 'Buyer', 'host' => 'Broker or owner', 'partner' => 'Partner firm', 'admin' => 'The Unique Island team'];

    protected $fillable = ['deal_id', 'user_id', 'role', 'body', 'reported_at', 'attachment_path', 'attachment_name', 'attachment_size'];

    protected function casts(): array
    {
        return ['reported_at' => 'datetime'];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
