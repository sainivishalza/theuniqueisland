<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A buyer or renter saying what they are looking for. Shown only after staff approve it, and never with their name or email. */
class WantedPost extends Model
{
    /** Days a post stays on the board after approval. */
    public const DAYS = 90;

    protected $fillable = ['name', 'email', 'listing_type', 'country_code', 'budget', 'currency', 'min_area_ha', 'description', 'status', 'approved_at', 'co_buy'];

    protected static function booted(): void
    {
        static::saving(function (WantedPost $post) {
            if ($post->status === 'approved' && ! $post->approved_at) {
                $post->approved_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return ['budget' => 'decimal:2', 'min_area_ha' => 'decimal:2', 'approved_at' => 'datetime', 'co_buy' => 'boolean'];
    }

    public function scopeOnBoard(Builder $query): Builder
    {
        return $query->where('status', 'approved')->where('approved_at', '>', now()->subDays(self::DAYS));
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }
}
