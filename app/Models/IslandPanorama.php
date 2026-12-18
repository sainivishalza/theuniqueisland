<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** One 360 degree (equirectangular) photo of an island, with the arrows that lead to the other photos of the tour. */
class IslandPanorama extends Model implements HasMedia
{
    use InteractsWithMedia;

    /** Most panoramas one island may have. */
    public const MAX_PER_ISLAND = 8;

    protected $fillable = [
        'island_id', 'label', 'sort', 'default_yaw', 'default_pitch', 'hotspots',
    ];

    protected function casts(): array
    {
        return ['hotspots' => 'array', 'default_yaw' => 'float', 'default_pitch' => 'float'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('panorama')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // 1024 wide for the list and the loading preview; 4096 wide for the viewer (phones cannot hold bigger textures).
        $this->addMediaConversion('preview')->width(1024)->format('webp')->performOnCollections('panorama')->nonQueued();
        $this->addMediaConversion('tour')->width(4096)->format('webp')->performOnCollections('panorama')->nonQueued();
    }

    public function previewUrl(): ?string
    {
        $media = $this->getFirstMedia('panorama');

        return $media ? ($media->getUrl('preview') ?: $media->getUrl()) : null;
    }

    public function tourUrl(): ?string
    {
        $media = $this->getFirstMedia('panorama');

        return $media ? ($media->getUrl('tour') ?: $media->getUrl()) : null;
    }
}
