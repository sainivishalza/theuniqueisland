<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\SavedSearch;
use App\Models\WantedPost;
use Illuminate\Support\Collection;

/**
 * Where buyers are looking, by country, over the last 90 days: enquiries on islands there, island-wanted posts and saved searches,
 * next to how many live islands we show there. Countries with many buyers and few islands are where to find more sellers.
 */
class BuyerDemand
{
    /** @return Collection<int, array{code: string, country: string, enquiries: int, wanted: int, searches: int, demand: int, islands: int, per_island: float}> */
    public static function byCountry(int $days = 90): Collection
    {
        $since = now()->subDays($days);
        $enquiries = Enquiry::where('enquiries.created_at', '>=', $since)->where('enquiries.status', '!=', 'flagged')
            ->join('islands', 'islands.id', '=', 'enquiries.island_id')->selectRaw('islands.country_code as code, count(*) as n')->groupBy('islands.country_code')->pluck('n', 'code');
        $wanted = WantedPost::where('created_at', '>=', $since)->whereNotNull('country_code')->selectRaw('country_code as code, count(*) as n')->groupBy('country_code')->pluck('n', 'code');
        $searches = SavedSearch::where('created_at', '>=', $since)->get(['filters'])
            ->map(fn (SavedSearch $s) => strtoupper((string) (((array) $s->filters)['country'] ?? '')))->filter(fn ($c) => strlen($c) === 2)->countBy();
        $islands = Island::live()->selectRaw('country_code as code, count(*) as n')->groupBy('country_code')->pluck('n', 'code');
        $codes = collect([...$enquiries->keys(), ...$wanted->keys(), ...$searches->keys()])->unique();
        $names = Country::whereIn('code', $codes)->pluck('name', 'code');

        return $codes->map(function (string $code) use ($enquiries, $wanted, $searches, $islands, $names) {
            $demand = (int) ($enquiries[$code] ?? 0) + (int) ($wanted[$code] ?? 0) + (int) ($searches[$code] ?? 0);
            $count = (int) ($islands[$code] ?? 0);

            return ['code' => $code, 'country' => (string) ($names[$code] ?? $code), 'enquiries' => (int) ($enquiries[$code] ?? 0), 'wanted' => (int) ($wanted[$code] ?? 0),
                'searches' => (int) ($searches[$code] ?? 0), 'demand' => $demand, 'islands' => $count, 'per_island' => round($demand / max(1, $count), 1)];
        })->sortByDesc('demand')->values();
    }
}
