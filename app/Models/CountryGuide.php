<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A country's buying guide. Buyers and the agent see it only once the owner approved it, after a partner firm checked it. */
class CountryGuide extends Model
{
    protected $fillable = ['country_code', 'foreign_ownership', 'company_route', 'visa_note', 'checked_by_provider_id', 'checked_on', 'status', 'approved_at', 'approved_by'];

    protected function casts(): array
    {
        return ['checked_on' => 'date', 'approved_at' => 'datetime'];
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved')->whereNotNull('approved_at')->whereNotNull('checked_by_provider_id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'checked_by_provider_id');
    }

    public static function approvedFor(?string $countryCode): ?self
    {
        return $countryCode ? self::approved()->with('checkedBy')->where('country_code', strtoupper($countryCode))->first() : null;
    }
}
