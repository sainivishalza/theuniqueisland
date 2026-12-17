<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Facades\DB;

/**
 * Page views per island per day (a number only: no visitor is recorded), for the host's chart.
 * Interface: `hit(island)`, `series(islandIds, days) -> [islandId => int[] oldest to newest]`, `sparkline(int[]) -> points for an SVG polyline`.
 */
class ViewCounter
{
    public function hit(Island $island): void
    {
        $island->increment('views');

        $day = now()->toDateString();
        $updated = DB::table('island_view_days')->where(['island_id' => $island->id, 'day' => $day])->increment('views');

        if ($updated === 0) {
            DB::table('island_view_days')->insertOrIgnore(['island_id' => $island->id, 'day' => $day, 'views' => 1]);
            // Lost a race with another first visit of the day: count this one on the existing row.
            if (DB::table('island_view_days')->where(['island_id' => $island->id, 'day' => $day])->value('views') === 0) {
                DB::table('island_view_days')->where(['island_id' => $island->id, 'day' => $day])->increment('views');
            }
        }
    }

    /**
     * @param  array<int, int>  $islandIds
     * @return array<int, array<int, int>>
     */
    public function series(array $islandIds, int $days = 30): array
    {
        $from = now()->subDays($days - 1)->toDateString();
        $rows = DB::table('island_view_days')->whereIn('island_id', $islandIds)->where('day', '>=', $from)->get(['island_id', 'day', 'views'])->groupBy('island_id');
        $out = [];

        foreach ($islandIds as $id) {
            $byDay = ($rows[$id] ?? collect())->pluck('views', 'day');
            $out[$id] = array_map(fn (int $ago) => (int) ($byDay[now()->subDays($ago)->toDateString()] ?? 0), range($days - 1, 0));
        }

        return $out;
    }

    /** @param array<int, int> $values */
    public function sparkline(array $values): string
    {
        $max = max(1, ...($values ?: [0]));
        $last = max(1, count($values) - 1);

        return collect($values)->map(fn ($v, $i) => round($i * 100 / $last, 1).','.round(24 - $v / $max * 22, 1))->implode(' ');
    }
}
