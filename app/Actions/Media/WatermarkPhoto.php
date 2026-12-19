<?php

namespace App\Actions\Media;

use App\Models\Island;
use App\Settings\SiteSettings;
use App\Support\Watermark;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Marks the web copies of a listing photo when the admin has turned the watermark on. The uploaded original stays clean, so it can be rebuilt either way. */
class WatermarkPhoto
{
    public function __construct(private SiteSettings $site, private Watermark $watermark) {}

    public function __invoke(Media $media, string $conversion): void
    {
        if (! $this->site->watermark_enabled || $media->model_type !== Island::class || ! in_array($media->collection_name, ['photos', 'journal'], true)) {
            return;
        }

        $this->watermark->corner($media->getPath($conversion), $this->site->watermark_text ?: $this->site->site_name, $this->site->photo_quality);
    }
}
