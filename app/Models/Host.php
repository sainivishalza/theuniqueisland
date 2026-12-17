<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Host extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity;

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['status', 'plan', 'verified_at'])->logOnlyDirty();
    }

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function registerMediaCollections(): void
    {
        // Private ID/licence documents: stored on the local (non-public) disk.
        $this->addMediaCollection('id_document')->useDisk('local');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function islands(): HasMany
    {
        return $this->hasMany(Island::class);
    }
}
