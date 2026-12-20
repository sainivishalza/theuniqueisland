<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Counts the errors of the day by kind, without request data, for the morning email. Never throws: it runs while something is already wrong. */
class ErrorLog
{
    private const KEY = 'errors-today';

    public static function record(\Throwable $e): void
    {
        try {
            $errors = Cache::get(self::KEY, []);
            // Kind and place only: an error message can hold what a visitor typed.
            $key = get_class($e).' at '.Str::after($e->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$e->getLine();
            if (isset($errors[$key]) || count($errors) < 30) {
                $errors[$key] = ($errors[$key] ?? 0) + 1;
                Cache::put(self::KEY, $errors, now()->addDays(2));
            }
        } catch (\Throwable) {
        }
    }

    /** @return array<string, int> */
    public static function take(): array
    {
        return Cache::pull(self::KEY, []);
    }
}
