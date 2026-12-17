<?php

namespace App\Support;

use App\Models\Island;

/**
 * A 0 to 100 score for how complete and convincing a listing is, with the next things to improve.
 * Interface: `assess(island) -> array{score: int, tips: string[]}`. Uses the island's loaded media, so a dashboard can show it for every island without extra queries.
 * Nothing is blocked by a low score; it is advice for the host.
 */
class ListingQuality
{
    /** Photos narrower than this look soft on a large screen. */
    public const SMALL_PHOTO_PX = 1000;

    /** @return array{score: int, tips: array<int, string>} */
    public function assess(Island $island): array
    {
        $photos = $island->media->where('collection_name', 'photos')->count();
        $documents = $island->media->where('collection_name', 'documents')->count();
        $description = mb_strlen(trim((string) $island->getTranslation('description', 'en', false)));
        $amenities = count((array) $island->amenities);

        $score = 0;
        $tips = [];

        $score += $this->points($photos >= 8, $photos >= 4, 25, 12, $tips, 'Add more photos: listings with 8 or more get far more enquiries ('.$photos.' now).');
        $score += $this->points($description >= 400, $description >= 150, 20, 10, $tips, 'Write a longer description (400+ characters): access, buildings, water, power, what makes it special.');
        $score += $this->points($documents > 0, false, 15, 0, $tips, 'Upload ownership documents. Buyers and our reviewers look for them first.');
        $score += $this->points($amenities >= 5, $amenities >= 2, 10, 5, $tips, 'List more amenities (5 or more).');
        $score += $this->points(filled($island->getTranslation('tagline', 'en', false)), false, 5, 0, $tips, 'Add a one-line tagline.');
        $score += $this->points($island->lat !== null && $island->lng !== null, false, 5, 0, $tips, 'Pin the island on the map.');
        $score += $this->points($island->sale_price || $island->rent_price_night, false, 5, 0, $tips, 'Show a price: listings without one get fewer enquiries.');
        $score += $this->points(filled($island->video_url), false, 5, 0, $tips, 'Add a video link (a short drone or walk-through video helps).');
        $score += $this->points(filled($island->ownership_type), false, 5, 0, $tips, 'State the ownership type.');
        $score += $this->points(filled($island->nearest_city), false, 5, 0, $tips, 'Say which town or airport is nearest and how far.');

        $photoMedia = $island->media->where('collection_name', 'photos');
        $small = $photoMedia->filter(fn ($m) => ($w = (int) $m->getCustomProperty('width')) > 0 && $w < self::SMALL_PHOTO_PX)->count();
        $copies = $photoMedia->pluck('custom_properties.sha1')->filter()->countBy()->filter(fn ($n) => $n > 1)->sum() - $photoMedia->pluck('custom_properties.sha1')->filter()->countBy()->filter(fn ($n) => $n > 1)->count();

        if ($small > 0) {
            $tips[] = "{$small} photo(s) are under ".self::SMALL_PHOTO_PX.' pixels wide and will look blurry on large screens. Upload the original from your camera.';
        }
        if ($copies > 0) {
            $tips[] = "{$copies} photo(s) were uploaded more than once. Remove the repeats.";
        }

        return ['score' => $score, 'tips' => $tips];
    }

    /** @param array<int, string> $tips */
    private function points(mixed $full, mixed $partial, int $fullPoints, int $partialPoints, array &$tips, string $tip): int
    {
        if ($full) {
            return $fullPoints;
        }

        $tips[] = $tip;

        return $partial ? $partialPoints : 0;
    }
}
