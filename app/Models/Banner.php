<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Banner extends Model
{
    use LogsActivity;

    protected $fillable = [
        'title', 'body', 'link_url', 'position', 'is_active', 'starts_at',
        'ends_at', 'target_paths', 'style',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['title', 'is_active', 'position'])->logOnlyDirty();
    }

    /** Active now and aimed at this path (no targets = every page). */
    public function scopeVisibleOn(Builder $query, string $path): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('target_paths')->orWhereJsonLength('target_paths', 0)->orWhereJsonContains('target_paths', $path));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'target_paths' => 'array'];
    }
}
