<?php

namespace App\Support;

use App\Models\Island;

/**
 * Reasons a moderator should look twice at a listing, in plain words. Never blocks anything: it only informs the reviewer.
 *
 * Interface: `flags(island) -> string[]` (empty = nothing unusual).
 */
class ListingRisk
{
    /** Needs this many live comparables in the same country and currency before the price check means anything. */
    public const MIN_COMPARABLES = 5;

    /** @return array<int, string> */
    public function flags(Island $island): array
    {
        $flags = [];

        if (! $island->media()->where('collection_name', 'documents')->exists()) {
            $flags[] = 'No ownership documents uploaded';
        }

        if ($island->documents_expire_on && $island->documents_expire_on->isPast()) {
            $flags[] = 'The lease or permit date has passed ('.$island->documents_expire_on->toFormattedDateString().')';
        }

        if ($low = $this->pricePerHectareFlag($island)) {
            $flags[] = $low;
        }

        $text = mb_strtolower(implode(' ', array_filter([$island->getTranslation('description', 'en', false), $island->getTranslation('tagline', 'en', false), $island->rules])));
        foreach (['western union', 'moneygram', 'gift card', 'bitcoin', 'wire transfer', 'deposit to secure'] as $phrase) {
            if (str_contains($text, $phrase)) {
                $flags[] = "Description mentions \"{$phrase}\"";
            }
        }

        return $flags;
    }

    private function pricePerHectareFlag(Island $island): ?string
    {
        if (! $island->sale_price || ! $island->area_ha || (float) $island->area_ha <= 0 || ! $island->country_code) {
            return null;
        }

        $perHa = Island::query()->where('status', 'live')->where('id', '!=', $island->id)->where('country_code', $island->country_code)
            ->where('sale_currency', $island->sale_currency)->where('sale_price', '>', 0)->where('area_ha', '>', 0)
            ->limit(200)->get(['sale_price', 'area_ha'])->map(fn ($i) => (float) $i->sale_price / (float) $i->area_ha)->sort()->values();

        if ($perHa->count() < self::MIN_COMPARABLES) {
            return null;
        }

        $median = $perHa[intdiv($perHa->count(), 2)];
        $mine = (float) $island->sale_price / (float) $island->area_ha;

        return $mine < $median * 0.25 ? sprintf('Price per hectare (%s) is under a quarter of the median for similar listings (%s)', number_format($mine), number_format($median)) : null;
    }
}
