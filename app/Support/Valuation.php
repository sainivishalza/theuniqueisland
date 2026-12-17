<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Facades\Cache;

/**
 * An indicative price range for an island, from what similar live listings are asking per hectare.
 *
 * Interface: `estimate(island) -> ?array{low, mid, high, count, scope, position}`. Null when there are too few comparable listings to say anything.
 * `position` says where the asking price sits: below, within or above the range. This is NOT an appraisal: it only reflects asking prices on this site.
 * Comparables: same country and currency; same island type when at least MIN_COMPARABLES share it, otherwise any type in the country.
 */
class Valuation
{
    public const MIN_COMPARABLES = 5;

    /** @return array{low: float, mid: float, high: float, count: int, scope: string, position: ?string}|null */
    public function estimate(Island $island): ?array
    {
        if (! $island->country_code || (float) $island->area_ha <= 0) {
            return null;
        }

        $currency = $island->sale_currency ?: 'USD';
        $sameType = $this->perHectare($island->country_code, $currency, $island->island_type, $island->id);
        $useType = count($sameType) >= self::MIN_COMPARABLES;
        $perHa = $useType ? $sameType : $this->perHectare($island->country_code, $currency, null, $island->id);

        if (count($perHa) < self::MIN_COMPARABLES) {
            return null;
        }

        $area = (float) $island->area_ha;
        $low = $this->percentile($perHa, 0.25) * $area;
        $mid = $this->percentile($perHa, 0.5) * $area;
        $high = $this->percentile($perHa, 0.75) * $area;
        $asking = (float) $island->sale_price;

        return [
            'low' => $low, 'mid' => $mid, 'high' => $high, 'count' => count($perHa), 'currency' => $currency,
            'scope' => $useType ? 'similar '.($island->island_type ?? '').' islands in this country' : 'islands in this country',
            'position' => $asking > 0 ? ($asking < $low ? 'below' : ($asking > $high ? 'above' : 'within')) : null,
        ];
    }

    /** @return array<int, float> sorted asking prices per hectare of comparable live listings (cached for an hour) */
    private function perHectare(string $country, string $currency, ?string $type, int $exceptId): array
    {
        $all = Cache::remember("valuation.{$country}.{$currency}.".($type ?? 'any'), 3600, fn () => Island::query()->live()->where('country_code', $country)->where('sale_currency', $currency)
            ->where('sale_price', '>', 0)->where('area_ha', '>', 0)->when($type, fn ($q) => $q->where('island_type', $type))->limit(300)
            ->get(['id', 'sale_price', 'area_ha'])->map(fn ($i) => ['id' => $i->id, 'v' => (float) $i->sale_price / (float) $i->area_ha])->all());

        return collect($all)->where('id', '!=', $exceptId)->pluck('v')->sort()->values()->all();
    }

    /** @param array<int, float> $sorted */
    private function percentile(array $sorted, float $p): float
    {
        $i = ($p) * (count($sorted) - 1);
        $lo = (int) floor($i);
        $hi = (int) ceil($i);

        return $sorted[$lo] + ($sorted[$hi] - $sorted[$lo]) * ($i - $lo);
    }
}
