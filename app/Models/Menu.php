<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Menu extends Model
{
    use LogsActivity;

    protected $fillable = [
        'location', 'items',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['location', 'items'])->logOnlyDirty();
    }

    /** @return array<int, array{label: string, url: string, new_tab?: bool}> */
    public static function items(string $location, array $fallback = []): array
    {
        return Cache::rememberForever("menu.{$location}", fn () => static::where('location', $location)->value('items') ?? null) ?: $fallback;
    }

    protected static function booted(): void
    {
        $flush = fn (Menu $m) => Cache::forget("menu.{$m->location}");
        static::saved($flush);
        static::deleted($flush);
    }

    protected function casts(): array
    {
        return ['items' => 'array'];
    }
}
