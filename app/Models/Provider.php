<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/** A lawyer, surveyor or service who agreed to be listed. Nothing appears publicly until published. */
class Provider extends Model
{
    /** What a partner firm handles for a buyer. */
    public const SERVICES = ['property' => 'Property transfer', 'immigration' => 'Immigration and visas', 'company' => 'Company formation', 'financing' => 'Financing and loans'];

    public const KINDS = ['lawyer' => 'Property lawyers', 'surveyor' => 'Surveyors and engineers', 'builder' => 'Builders, solar power and water', 'service' => 'Island services'];

    protected $fillable = ['kind', 'name', 'country_code', 'role', 'languages', 'contact', 'fee_note', 'consented_on', 'is_published', 'email', 'jurisdiction', 'bar_registration', 'source_url', 'island_experience', 'invite_status', 'user_id', 'services', 'countries_served'];

    protected function casts(): array
    {
        return ['consented_on' => 'date', 'is_published' => 'boolean', 'services' => 'array', 'countries_served' => 'array'];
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

    /** Firms based in the country or that say they serve it. */
    public function scopeServesCountry(Builder $query, string $countryCode): Builder
    {
        $code = strtoupper($countryCode);

        return $query->where(fn (Builder $q) => $q->where('country_code', $code)->orWhereJsonContains('countries_served', $code));
    }

    /** @return array<int, string> */
    public function serviceList(): array
    {
        return array_values(array_intersect(array_keys(self::SERVICES), (array) ($this->services ?? [])));
    }

    /** The firm's login for the partner area, once the owner has invited it. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
