<?php

namespace App\Support;

use App\Models\Island;

/**
 * How a listing's asking price compares with similar live listings on our own site: same country, for sale, with a size.
 * It is a hint for the owner and the host, never a valuation, and is never sent to buyers.
 */
class PriceInsight
{
    public static function for(Island $island): ?string
    {
        $similar = Island::where('status', 'live')->whereKeyNot($island->id)->where('country_code', $island->country_code)
            ->whereIn('listing_type', ['sale', 'both'])->where('sale_price', '>', 0)->where('area_ha', '>', 0)
            ->where('sale_currency', $island->sale_currency ?: 'USD')->get(['sale_price', 'area_ha']);
        if ($similar->count() < 3) {
            return null;
        }
        $perHa = $similar->map(fn (Island $i) => (float) $i->sale_price / (float) $i->area_ha)->sort()->values();
        $median = $perHa[intdiv($perHa->count(), 2)];
        $line = 'Similar live listings in '.$island->country_code.' ('.$similar->count().'): median '.($island->sale_currency ?: 'USD').' '.number_format($median).' per hectare.';
        if ($island->sale_price > 0 && $island->area_ha > 0) {
            $own = (float) $island->sale_price / (float) $island->area_ha;
            $line .= ' This one: '.number_format($own).' per hectare ('.($own > $median ? round(($own / $median - 1) * 100).'% above' : round((1 - $own / $median) * 100).'% below').' the median).';
        }

        return $line;
    }
}
