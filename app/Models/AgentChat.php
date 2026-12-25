<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One visitor's conversation with the chat box. Messages are plain text, kept as [{role, text}]. */
class AgentChat extends Model
{
    protected $fillable = ['token', 'user_id', 'island_id', 'messages', 'email', 'phone', 'handed_off_at'];

    protected function casts(): array
    {
        return ['messages' => 'array', 'handed_off_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }
}
