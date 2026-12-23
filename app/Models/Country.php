<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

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

    public function islands(): HasMany
    {
        return $this->hasMany(Island::class, 'country_code', 'code');
    }
}
