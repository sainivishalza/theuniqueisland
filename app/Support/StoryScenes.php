<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Collection;

/**
 * Decides which scenes an island's "Story" page shows, and in what order.
 *
 * Interface: `defaults()`, `normalize(stored)` (the owner's saved order, repaired) and `for(island, tour, photos)` (what the page renders).
 * A scene appears only when the island has the material for it, so no scene is ever hand-coded per island and none is empty.
 * The owner can switch scenes off, reorder them and edit captions; unknown or missing keys in saved data are repaired here.
 */
class StoryScenes
{
    /** Scene keys in their default order. */
    public const KEYS = ['hero', 'approach', 'tour', 'analysis', 'legal', 'editorial', 'cta'];

    /** @return array<int, array{key: string, enabled: bool, caption: string}> */
    public static function defaults(): array
    {
        return array_map(fn (string $key) => ['key' => $key, 'enabled' => true, 'caption' => ''], self::KEYS);
    }

    /**
     * Keeps the saved order for known keys, drops unknown ones, appends missing ones, and coerces the fields.
     *
     * @param  array<int, mixed>|null  $stored
     * @return array<int, array{key: string, enabled: bool, caption: string}>
     */
    public static function normalize(?array $stored): array
    {
        $seen = [];
        $out = [];

        foreach ((array) $stored as $row) {
            $key = is_array($row) ? ($row['key'] ?? null) : null;

            if (! in_array($key, self::KEYS, true) || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = ['key' => $key, 'enabled' => (bool) ($row['enabled'] ?? true), 'caption' => mb_substr(trim(strip_tags((string) ($row['caption'] ?? ''))), 0, 60)];
        }

        foreach (self::defaults() as $row) {
            isset($seen[$row['key']]) || $out[] = $row;
        }

        return $out;
    }

    /**
     * The scenes to render, in order, each with its optional caption.
     *
     * @param  array{panoramas: array<int, mixed>, video: ?array{type: string}}  $tour
     * @param  Collection<int, mixed>  $photos
     * @return array<int, array{key: string, caption: string}>
     */
    public function for(Island $island, array $tour, Collection $photos): array
    {
        $available = [
            'hero' => true,
            'approach' => ($tour['video']['type'] ?? null) === 'file' || $photos->count() >= 2,
            'tour' => $tour['panoramas'] !== [],
            'analysis' => $island->area_ha || $island->sale_price || $island->rent_price_night || $island->bedrooms || $island->max_guests,
            'legal' => true,
            'editorial' => trim(strip_tags((string) $island->getTranslation('description', 'en'))) !== '' || $island->climate || $island->nearest_airport || $island->boat_access || $island->nearest_city,
            'cta' => true,
        ];

        return collect(self::normalize($island->story_scenes))
            ->filter(fn (array $s) => $s['enabled'] && ($available[$s['key']] ?? false))
            ->map(fn (array $s) => ['key' => $s['key'], 'caption' => $s['caption']])
            ->values()->all();
    }
}
