<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IslandQuestion extends Model
{
    protected $fillable = [
        'island_id', 'asker_name', 'question', 'answer', 'status', 'answered_at',
    ];

    protected function casts(): array
    {
        return ['answered_at' => 'datetime'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public const STATUSES = ['pending' => 'Waiting for an answer', 'review' => 'Answered, waiting for your approval', 'published' => 'Shown on the site', 'hidden' => 'Hidden'];

    /** Only answered, published questions are shown to the public. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNotNull('answer')->orderByDesc('answered_at');
    }
}
