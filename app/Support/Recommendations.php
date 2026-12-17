<?php

namespace App\Support;

use App\Models\Island;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * "Islands you might like", worked out from what a person saved. Nothing is tracked: it only looks at their favourites.
 * Interface: `for(user, limit) -> Collection<Island>` (live islands they have not saved; empty when they saved nothing).
 * Score: same country as most of their saves (+3), same island type (+2), asking price within half to double their typical saved price (+2), same listing type (+1).
 * An island needs at least 3 points to be suggested.
 */
class Recommendations
{
    /** @return Collection<int, Island> */
    public function for(User $user, int $limit = 6): Collection
    {
        $saved = $user->favourites()->get(['islands.id', 'country_code', 'island_type', 'sale_price', 'listing_type']);

        if ($saved->isEmpty()) {
            return collect();
        }

        $country = $saved->pluck('country_code')->filter()->countBy()->sortDesc()->keys()->first();
        $types = $saved->pluck('island_type')->filter()->unique()->all();
        $listing = $saved->pluck('listing_type')->filter()->countBy()->sortDesc()->keys()->first();
        $prices = $saved->pluck('sale_price')->filter(fn ($p) => (float) $p > 0)->map(fn ($p) => (float) $p)->sort()->values();
        $median = $prices->isEmpty() ? null : $prices[intdiv($prices->count(), 2)];

        return Island::query()->live()->forCards()->with(['country', 'media'])->whereNotIn('islands.id', $saved->pluck('id'))->limit(200)->get()
            ->map(function (Island $i) use ($country, $types, $listing, $median) {
                $i->setAttribute('match_score', ($i->country_code === $country ? 3 : 0) + (in_array($i->island_type, $types, true) ? 2 : 0) + ($i->listing_type === $listing ? 1 : 0)
                    + ($median && (float) $i->sale_price >= $median * 0.5 && (float) $i->sale_price <= $median * 2 ? 2 : 0));

                return $i;
            })->filter(fn (Island $i) => $i->match_score >= 3)->sortByDesc('match_score')->values()->take($limit);
    }
}
