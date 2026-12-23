<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/** @property string $name */
class Country extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code', 'name', 'flag', 'currency', 'island_count',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'currency'])->logOnlyDirty();
    }

    /** Shown in the visitor's language when the stored name is the plain English name of the country; custom names stay as written. */
    protected function name(): Attribute
    {
        return Attribute::get(function (?string $value, array $attributes) {
            $locale = app()->getLocale();
            $code = $attributes['code'] ?? null;
            if ($locale === 'en' || ! $value || ! $code || ! class_exists(\Locale::class)) {
                return $value;
            }
            if (\Locale::getDisplayRegion('-'.$code, 'en') !== $value) {
                return $value;
            }

            return \Locale::getDisplayRegion('-'.$code, $locale) ?: $value;
        });
    }

    /**
     * Only the countries that have a live island (for sale, for rent, or either), with how many, sorted by the name shown.
     * Search dropdowns use this, so a country appears as soon as its first island is published.
     *
     * @return Collection<int, self>
     */
    public static function withIslands(?string $listing = null): Collection
    {
        $live = fn ($query) => $query->live()->when($listing, fn ($query) => $query->whereIn('listing_type', [$listing, 'both']));

        return self::query()->whereHas('islands', $live)->withCount(['islands as live_count' => $live])->get()->sortBy('name')->values();
    }

    public function islands(): HasMany
    {
        return $this->hasMany(Island::class, 'country_code', 'code');
    }
}
