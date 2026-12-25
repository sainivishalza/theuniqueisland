<?php

namespace App\Support;

use App\Models\Host;
use App\Models\Island;
use App\Models\ScrapeQueue;
use Illuminate\Support\Facades\DB;

/** The target of 1,000 live listings: where we stand, where the listings are, and how the owners and brokers we found are moving towards listing. */
class ListingGoal
{
    public const TARGET = 1000;

    /** Country codes by region; anything else counts as Other. */
    private const REGIONS = [
        'Asia and the Pacific' => ['PH', 'ID', 'MY', 'TH', 'VN', 'KH', 'MM', 'LK', 'MV', 'IN', 'JP', 'KR', 'CN', 'TW', 'HK', 'SG', 'BD', 'AU', 'NZ', 'FJ', 'PF', 'NC', 'VU', 'WS', 'TO', 'PG', 'SB', 'KI', 'MH', 'FM', 'PW', 'CK', 'NU', 'TV', 'GU', 'MP', 'AS'],
        'Caribbean and the Americas' => ['US', 'CA', 'MX', 'BZ', 'GT', 'HN', 'NI', 'CR', 'PA', 'CO', 'VE', 'BR', 'AR', 'CL', 'PE', 'EC', 'UY', 'BS', 'BB', 'TC', 'VG', 'VI', 'KY', 'JM', 'HT', 'DO', 'PR', 'AG', 'KN', 'LC', 'VC', 'GD', 'TT', 'AW', 'CW', 'SX', 'BQ', 'MF', 'BL', 'GP', 'MQ', 'DM', 'AI', 'MS', 'BM', 'SR', 'GY', 'GF', 'FK'],
        'Europe' => ['GB', 'IE', 'FR', 'ES', 'PT', 'IT', 'GR', 'HR', 'ME', 'AL', 'MT', 'CY', 'TR', 'SE', 'NO', 'FI', 'DK', 'IS', 'EE', 'LV', 'LT', 'DE', 'NL', 'BE', 'PL', 'SI', 'CH', 'AT'],
        'Africa and the Middle East' => ['SC', 'MU', 'MG', 'MZ', 'TZ', 'KE', 'ZA', 'NA', 'CV', 'ST', 'GH', 'SN', 'GW', 'EG', 'AE', 'SA', 'OM', 'QA', 'BH', 'KW', 'IL', 'JO', 'MA', 'TN', 'KM', 'YT', 'RE'],
    ];

    public static function live(): int
    {
        return Island::where('status', 'live')->count();
    }

    public static function percent(): int
    {
        return min(100, intdiv(self::live() * 100, self::TARGET));
    }

    /** @return array<string, int> region => live listings, largest first */
    public static function byRegion(): array
    {
        $counts = [];
        foreach (Island::where('status', 'live')->select('country_code', DB::raw('count(*) as total'))->groupBy('country_code')->pluck('total', 'country_code') as $code => $total) {
            $region = collect(self::REGIONS)->search(fn (array $codes) => in_array(strtoupper((string) $code), $codes, true)) ?: 'Other';
            $counts[$region] = ($counts[$region] ?? 0) + (int) $total;
        }
        arsort($counts);

        return $counts;
    }

    /** @return array<string, int> country code => live listings, most first */
    public static function byCountry(int $take = 10): array
    {
        return Island::where('status', 'live')->select('country_code', DB::raw('count(*) as total'))->groupBy('country_code')->orderByDesc('total')->limit($take)
            ->pluck('total', 'country_code')->map(fn ($n) => (int) $n)->all();
    }

    /** @return array<string, int> stage => how many, in order */
    public static function pipeline(): array
    {
        return [
            'Found' => ScrapeQueue::where('status', 'new')->count() + Host::where('is_broker', true)->where('permission_status', 'not_contacted')->count(),
            'Contacted' => Host::where('permission_status', 'sent')->count() + ScrapeQueue::where('status', 'contacted')->count(),
            'Replied' => Host::where('permission_status', 'replied')->count(),
            'Listing started' => Island::whereIn('status', ['draft', 'pending'])->count(),
            'Listed' => self::live(),
            'Declined' => Host::where('permission_status', 'refused')->count() + ScrapeQueue::where('status', 'rejected')->count(),
        ];
    }

    /** The regions with the fewest live listings, where outreach helps the goal most. */
    public static function gaps(int $take = 3): array
    {
        $counts = self::byRegion();
        $all = collect(array_keys(self::REGIONS))->mapWithKeys(fn (string $region) => [$region => $counts[$region] ?? 0])->sort();

        return $all->take($take)->all();
    }

    public static function gapLine(): string
    {
        return 'Fewest listings: '.collect(self::gaps())->map(fn (int $n, string $region) => "{$region} ({$n})")->implode(', ').'. Aim outreach there first.';
    }

    /** One line for the weekly summary email. */
    public static function line(): string
    {
        $regions = collect(self::byRegion())->map(fn (int $n, string $region) => "{$region} {$n}")->implode(', ');

        return 'Goal: '.self::live().' of '.number_format(self::TARGET).' live listings ('.self::percent().'%)'.($regions ? '. By region: '.$regions : '')
            .'. Owners and brokers: '.collect(self::pipeline())->except('Listed')->map(fn (int $n, string $stage) => mb_strtolower($stage).' '.$n)->implode(', ').'.';
    }
}
