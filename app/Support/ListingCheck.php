<?php

namespace App\Support;

use App\Models\Island;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * What a listing is missing before buyers trust it: the facts they always ask about, and photos that are too few or too small.
 * It only lists problems for a person to fix; it changes nothing.
 */
class ListingCheck
{
    public const MIN_PHOTOS = 5;

    public const MIN_PHOTO_WIDTH = 1200;

    /** @return array<int, string> */
    public static function problems(Island $island): array
    {
        $problems = [];
        $forSale = in_array($island->listing_type, ['sale', 'both'], true);
        $forRent = in_array($island->listing_type, ['rent', 'both'], true);
        foreach ([
            'size in hectares' => ! $island->area_ha,
            'asking price' => $forSale && ! $island->sale_price,
            'nightly rent' => $forRent && ! $island->rent_price_night,
            'ownership type' => ! $island->ownership_type,
            'nearest city' => ! $island->nearest_city,
            'nearest airport' => ! $island->nearest_airport,
            'map location' => ! $island->lat || ! $island->lng,
            'a description of at least 300 characters' => mb_strlen(strip_tags((string) $island->getTranslation('description', 'en', false))) < 300,
        ] as $label => $missing) {
            if ($missing) {
                $problems[] = 'Missing: '.$label;
            }
        }
        $photos = $island->getMedia('photos');
        if ($photos->count() < self::MIN_PHOTOS) {
            $problems[] = 'Only '.$photos->count().' photo(s); buyers expect at least '.self::MIN_PHOTOS.'.';
        }
        $small = $photos->filter(fn (Media $m) => ($w = self::width($m)) !== null && $w < self::MIN_PHOTO_WIDTH)->count();
        if ($small > 0) {
            $problems[] = $small.' photo(s) narrower than '.self::MIN_PHOTO_WIDTH.' pixels look blurry on large screens.';
        }

        return $problems;
    }

    private static function width(Media $media): ?int
    {
        if ($media->hasCustomProperty('width')) {
            return (int) $media->getCustomProperty('width');
        }
        $path = rescue(fn () => $media->getPath(), null, false);
        $size = $path && is_file($path) ? @getimagesize($path) : false;

        return $size ? (int) $size[0] : null;
    }
}
