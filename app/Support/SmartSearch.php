<?php

namespace App\Support;

use App\Models\Country;

/**
 * Turns a plain sentence such as "an island under 2 million in Belize with a dock, for 10 people" into the site's own search filters.
 * Rule-based and predictable: it only fills a filter when the words clearly say so, and passes nothing it read to anyone else.
 */
class SmartSearch
{
    private const AMENITY_WORDS = ['dock' => 'dock', 'jetty' => 'dock', 'pier' => 'dock', 'solar' => 'solar', 'wifi' => 'wifi', 'wi-fi' => 'wifi', 'internet' => 'wifi',
        'airstrip' => 'airstrip', 'runway' => 'airstrip', 'villa' => 'villa', 'house' => 'villa', 'fresh water' => 'water', 'water' => 'water', 'power' => 'power', 'electricity' => 'power', 'boat' => 'boat', 'staff' => 'staff'];

    /** @return array<string, mixed> filters for /islands */
    public static function parse(string $text): array
    {
        $t = ' '.mb_strtolower(trim($text)).' ';
        $f = [];
        if (preg_match('/\b(rent|rental|holiday|vacation|stay|night|nights|book)\b/u', $t)) {
            $f['listing'] = 'rent';
        } elseif (preg_match('/\b(buy|purchase|for sale|invest|own)\b/u', $t)) {
            $f['listing'] = 'sale';
        }
        $money = '(\d+(?:[.,]\d+)?)\s*(k|thousand|m|mn|million|bn|billion)?';
        if (preg_match('/\b(?:under|below|less than|up to|max(?:imum)?|budget(?: of)?)\s*(?:usd|us\$|\$|€|eur|£)?\s*'.$money.'\b/u', $t, $m)) {
            $f['max_price'] = self::amount($m[1], $m[2] ?? '');
            $f['price_currency'] = 'USD';
        }
        if (preg_match('/\b(?:over|above|more than|at least|from)\s*(?:usd|us\$|\$|€|eur|£)\s*'.$money.'\b/u', $t, $m)) {
            $f['min_price'] = self::amount($m[1], $m[2] ?? '');
            $f['price_currency'] = 'USD';
        }
        if (preg_match('/\b(?:at least|over|more than|minimum)?\s*(\d+(?:[.,]\d+)?)\s*(hectares?|ha|acres?)\b/u', $t, $m)) {
            $ha = (float) str_replace(',', '.', $m[1]) * (str_starts_with($m[2], 'acre') ? 0.4047 : 1);
            $f['min_ha'] = round($ha, 2);
        }
        if (preg_match('/\bfor\s+(\d{1,3})\s+(people|guests|persons|adults)\b/u', $t, $m)) {
            $f['guests'] = (int) $m[1];
            $f['listing'] ??= 'rent';
        }
        foreach (array_keys(IslandVocab::ISLAND_TYPES) as $type) {
            if (preg_match('/\b'.$type.'\b/u', $t)) {
                $f['island_type'] = $type;
                break;
            }
        }
        $amenities = [];
        foreach (self::AMENITY_WORDS as $word => $key) {
            if (preg_match('/\b'.preg_quote($word, '/').'\b/u', $t) && ! in_array($key, $amenities, true)) {
                $amenities[] = $key;
            }
        }
        if ($amenities) {
            $f['amenities'] = $amenities;
        }
        foreach (Country::whereHas('islands', fn ($q) => $q->live())->get(['code', 'name']) as $country) {
            $names = array_filter([mb_strtolower((string) $country->getRawOriginal('name')), mb_strtolower((string) $country->name)]);
            foreach ($names as $name) {
                if ($name !== '' && str_contains($t, ' '.$name)) {
                    $f['country'] = $country->code;
                    break 2;
                }
            }
        }
        if (! $f) {
            $f['q'] = mb_substr(trim($text), 0, 80);
        }

        return $f;
    }

    private static function amount(string $number, string $unit): int
    {
        $n = (float) str_replace(',', '.', $number);

        return (int) round($n * match ($unit) {
            'k', 'thousand' => 1000, 'm', 'mn', 'million' => 1000000, 'bn', 'billion' => 1000000000, default => 1
        });
    }
}
