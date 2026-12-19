<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Long-term monthly averages for a place, from NASA POWER (free, no key). Sends coordinates rounded to about 10 km and nothing else. */
class Climate
{
    /** @return array<int, array{month: string, temp: float, rain: int}> Empty when the service cannot answer. */
    public function monthly(float $lat, float $lng): array
    {
        [$lat, $lng] = [round($lat, 1), round($lng, 1)];
        $key = "climate.{$lat}.{$lng}";
        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $rows = [];
        try {
            $data = Http::timeout(6)->get('https://power.larc.nasa.gov/api/temporal/climatology/point', [
                'parameters' => 'T2M,PRECTOTCORR', 'community' => 'RE', 'latitude' => $lat, 'longitude' => $lng, 'format' => 'JSON',
            ])->throw()->json('properties.parameter');

            foreach (['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'] as $i => $m) {
                $temp = $data['T2M'][$m] ?? -999;
                $rain = $data['PRECTOTCORR'][$m] ?? -999; // millimetres per day
                if ($temp > -900 && $rain >= 0) {
                    $rows[] = ['month' => ucfirst(strtolower($m)), 'temp' => round($temp, 1), 'rain' => (int) round($rain * [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][$i])];
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // A failed lookup is retried within the hour, a good one is kept for a month.
        Cache::put($key, $rows, $rows ? now()->addDays(30) : now()->addHour());

        return $rows;
    }
}
