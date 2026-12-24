<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/** A lawyer, surveyor or service who agreed to be listed. Nothing appears publicly until published. */
class Provider extends Model
{
    public const KINDS = ['lawyer' => 'Property lawyers', 'surveyor' => 'Surveyors and engineers', 'service' => 'Island services'];

    protected $fillable = ['kind', 'name', 'country_code', 'role', 'languages', 'contact', 'fee_note', 'consented_on', 'is_published', 'email', 'jurisdiction', 'bar_registration', 'source_url', 'island_experience', 'invite_status', 'user_id'];

    protected function casts(): array
    {
        return ['consented_on' => 'date', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('has_providers'));
        static::deleted(fn () => Cache::forget('has_providers'));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** The firm's login for the partner area, once the owner has invited it. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
