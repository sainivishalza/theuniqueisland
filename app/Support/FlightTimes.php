<?php

namespace App\Support;

/**
 * Rough flying time to an island's nearest point from a few major cities: straight-line distance at an average 800 km/h plus
 * half an hour for take-off and landing. Shown as "about" and only as a guide; real trips need connections and a boat.
 */
class FlightTimes
{
    /** @var array<string, array{0: float, 1: float}> */
    public const CITIES = [
        'London' => [51.47, -0.45], 'New York' => [40.64, -73.78], 'Dubai' => [25.25, 55.36], 'Singapore' => [1.36, 103.99],
        'Mumbai' => [19.09, 72.87], 'Sydney' => [-33.94, 151.18], 'Hong Kong' => [22.31, 113.91], 'Miami' => [25.80, -80.29],
    ];

    /** @return array<string, float> hours by city, nearest first */
    public static function from(float $lat, float $lng): array
    {
        $hours = [];
        foreach (self::CITIES as $city => [$cityLat, $cityLng]) {
            $hours[$city] = round(self::km($lat, $lng, $cityLat, $cityLng) / 800 + 0.5, 1);
        }
        asort($hours);

        return $hours;
    }

    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
