<?php

namespace App\Models;

use App\Settings\PanelSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A host plan, fully editable by admins: price, how long it lasts, how many islands it allows, and whether its islands are featured. */
class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'price', 'currency', 'period_days', 'max_islands',
        'featured', 'description', 'is_active', 'is_default', 'sort',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'featured' => 'boolean', 'is_active' => 'boolean', 'is_default' => 'boolean'];
    }

    public function hosts(): HasMany
    {
        return $this->hasMany(Host::class);
    }

    public static function default(): self
    {
        return static::where('is_default', true)->first() ?? static::firstOrCreate(['slug' => 'free'], ['name' => 'Free', 'max_islands' => 3, 'is_default' => true, 'description' => 'List up to 3 islands for free.']);
    }

    public function isFree(): bool
    {
        return static::allFree() || (float) $this->price <= 0;
    }

    /** True while the admin switch "every plan is free" is on: no price is shown or asked for, no island limit, no end date. */
    public static function allFree(): bool
    {
        return app(PanelSettings::class)->free_plans;
    }
}
