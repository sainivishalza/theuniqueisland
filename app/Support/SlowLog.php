<?php

namespace App\Support;

use App\Settings\PanelSettings;
use Illuminate\Support\Facades\DB;

/** Records slow pages and slow database queries in slow_requests, without request data. Never throws. */
class SlowLog
{
    private static bool $writing = false;

    public static function page(string $path, int $ms): void
    {
        self::write('page', $path, $ms, null);
    }

    public static function query(string $sql, float $ms): void
    {
        if (str_contains($sql, 'slow_requests')) {
            return;
        }
        self::write('query', request()->path(), (int) round($ms), mb_substr($sql, 0, 1000));
    }

    private static function write(string $kind, string $path, int $ms, ?string $detail): void
    {
        if (self::$writing) {
            return;
        }
        try {
            $panels = app(PanelSettings::class);
            if (! $panels->slow_monitor || $ms < ($kind === 'page' ? $panels->slow_ms : max(500, intdiv($panels->slow_ms, 2)))) {
                return;
            }
            self::$writing = true;
            DB::table('slow_requests')->insert(['path' => mb_substr('/'.ltrim($path, '/'), 0, 255), 'kind' => $kind, 'ms' => $ms, 'detail' => $detail, 'created_at' => now()]);
        } catch (\Throwable) {
        } finally {
            self::$writing = false;
        }
    }
}
