<?php

namespace App\Console\Commands;

use App\Actions\Media\StripImageMetadata;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** One-off clean-up for pictures uploaded before metadata was removed automatically. Safe to run again. */
class StripMediaMetadata extends Command
{
    protected $signature = 'media:strip-metadata';

    protected $description = 'Remove camera and location data from stored public pictures';

    public function handle(StripImageMetadata $strip): int
    {
        $count = 0;
        Media::where('disk', 'public')->where('mime_type', 'like', 'image/%')->lazyById()->each(function (Media $media) use ($strip, &$count) {
            $strip($media);
            $count++;
        });
        $this->info("Checked {$count} picture(s).");

        return self::SUCCESS;
    }
}
