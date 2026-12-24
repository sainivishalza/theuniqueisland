<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One reply the AI agent wrote, waiting for a person to send, edit or drop it; or a message it handed to a person instead. */
class AgentDraft extends Model
{
    public const STATUSES = ['draft' => 'Waiting for you', 'handed_off' => 'Handed to you', 'sent' => 'Sent', 'discarded' => 'Dropped'];

    protected $fillable = ['source_type', 'source_id', 'deal_id', 'host_id', 'conversation_id', 'to_email', 'subject', 'incoming', 'body', 'intent', 'status', 'handoff_reason', 'model', 'input_tokens', 'output_tokens', 'reviewed_by', 'reviewed_at', 'original_body'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
