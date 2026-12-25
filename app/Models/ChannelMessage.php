<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A WhatsApp, Facebook or Instagram message or comment. Plain text only: nothing from outside is ever shown as HTML. */
class ChannelMessage extends Model
{
    protected $fillable = ['conversation_id', 'direction', 'kind', 'body', 'external_id', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    protected static function booted(): void
    {
        static::created(function (self $message): void {
            if ($message->direction === 'in') {
                $message->conversation?->learnBuyer();
            }
        });
    }
}
