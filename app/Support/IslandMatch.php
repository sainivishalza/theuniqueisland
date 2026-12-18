<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Collection;

/**
 * Ranks live islands against what a visitor says they want, and says why.
 *
 * Interface: `rank(wishes) -> Collection<{island, score, met, missed}>`. Plain rules, no guessing: a wish the listing says nothing about counts as not met.
 * `score` is the share of the visitor's own wishes that the listing meets (0 to 100).
 */
class IslandMatch
{
    public const RESULTS = 6;

    /**
     * @param  array{listing?: ?string, budget?: mixed, min_area?: mixed, island_type?: ?string, airport_km?: mixed, freehold?: mixed, amenities?: array<int, string>}  $wishes
     * @return Collection<int, array{island: Island, score: int, met: array<int, string>, missed: array<int, string>}>
     */
    public function rank(array $wishes): Collection
    {
        $rent = ($wishes['listing'] ?? 'sale') === 'rent';

        return Island::live()->forCards()->with(['country', 'media'])
            ->whereIn('listing_type', [$rent ? 'rent' : 'sale', 'both'])
            ->limit(500)->get()
            ->map(fn (Island $island) => $this->score($island, $wishes, $rent))
            ->sortByDesc('score')->take(self::RESULTS)->values();
    }

    /** How one listing measures up. @return array{island: Island, score: int, met: array<int, string>, missed: array<int, string>} */
    public function scoreFor(Island $island, array $wishes): array
    {
        return $this->score($island, $wishes, ($wishes['listing'] ?? 'sale') === 'rent');
    }

    /** @return array{island: Island, score: int, met: array<int, string>, missed: array<int, string>} */
    private function score(Island $island, array $wishes, bool $rent): array
    {
        $checks = [];
        $price = (float) ($rent ? $island->rent_price_night : $island->sale_price);
        $currency = $rent ? $island->rent_currency : $island->sale_currency;

        if ($budget = (float) ($wishes['budget'] ?? 0)) {
            $checks[$rent ? 'Within your nightly budget' : 'Within your budget'] = $price > 0 && Currency::convert($price, $currency ?: 'USD') <= $budget;
        }
        if ($area = (float) ($wishes['min_area'] ?? 0)) {
            $checks['At least '.$area.' ha'] = (float) $island->area_ha >= $area;
        }
        if ($type = $wishes['island_type'] ?? null) {
            $checks[ucfirst($type).' island'] = $island->island_type === $type;
        }
        if ($km = (float) ($wishes['airport_km'] ?? 0)) {
            $checks['Airport within '.$km.' km'] = $island->airport_distance_km !== null && (float) $island->airport_distance_km <= $km;
        }
        if (! empty($wishes['freehold'])) {
            $checks['Freehold or Torrens title'] = in_array($island->ownership_type, ['freehold', 'torrens_title'], true);
        }
        foreach ((array) ($wishes['amenities'] ?? []) as $amenity) {
            if (isset(IslandVocab::AMENITIES[$amenity])) {
                $checks[IslandVocab::AMENITIES[$amenity]] = in_array($amenity, (array) $island->amenities, true);
            }
        }

        $met = array_keys(array_filter($checks));

        return ['island' => $island, 'score' => $checks ? (int) round(count($met) / count($checks) * 100) : 0, 'met' => $met, 'missed' => array_keys(array_diff_key($checks, array_flip($met)))];
    }
}
