<?php

namespace App\Support;

use App\Models\CountryGuide;
use App\Models\Deal;
use App\Models\Provider;
use Illuminate\Support\Collection;

/**
 * Which partner firms the owner approved can help a buyer, from the island's country and what the buyer chose to share.
 *
 * A buyer from another country may also need immigration help, and a buyer buying through a company (or in a country where the
 * approved guide names a company route) needs company formation. Firms that cover every need come first, then by name: this is
 * about what a firm says it does, never a judgement that one firm is better.
 */
class PartnerMatch
{
    /** @return array<int, string> the services this buyer may need */
    public static function needs(?string $islandCountry, ?string $citizenship, ?string $buyingAs): array
    {
        $needs = ['property'];
        if ($islandCountry && $citizenship && strtoupper($citizenship) !== strtoupper($islandCountry)) {
            $needs[] = 'immigration';
        }
        if ($buyingAs === 'company' || filled(CountryGuide::approvedFor($islandCountry)?->company_route)) {
            $needs[] = 'company';
        }

        return $needs;
    }

    /** @return Collection<int, array{provider: Provider, covers: array<int, string>, missing: array<int, string>}> */
    public static function firms(?string $islandCountry, ?string $citizenship, ?string $buyingAs, bool $withLoginOnly = false, int $limit = 5): Collection
    {
        if (! $islandCountry) {
            return collect();
        }
        $needs = self::needs($islandCountry, $citizenship, $buyingAs);

        return Provider::published()->where('kind', 'lawyer')->servesCountry($islandCountry)
            ->when($withLoginOnly, fn ($q) => $q->whereNotNull('user_id'))->orderBy('name')->limit(50)->get()
            ->map(fn (Provider $p) => ['provider' => $p, 'covers' => array_values(array_intersect($needs, $p->serviceList() ?: ['property'])), 'missing' => array_values(array_diff($needs, $p->serviceList() ?: ['property']))])
            ->sortBy([fn ($a, $b) => count($a['missing']) <=> count($b['missing']), fn ($a, $b) => strcmp($a['provider']->name, $b['provider']->name)])
            ->take($limit)->values();
    }

    public static function forDeal(Deal $deal, bool $withLoginOnly = false): Collection
    {
        $deal->loadMissing('island');

        return self::firms($deal->island?->country_code, $deal->buyer_citizenship, $deal->buying_as, $withLoginOnly);
    }
}
