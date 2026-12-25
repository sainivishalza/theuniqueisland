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

    /**
     * Emails the owner the first time an error of a new kind happens, at most once an hour for each kind and ten an hour in all, when
     * error alerts are on (System, Panels). Kind and place only: an error message can hold what a visitor typed.
     */
    public static function alert(\Throwable $e): void
    {
        try {
            if (! app(\App\Settings\PanelSettings::class)->error_alerts || app()->runningUnitTests()) {
                return;
            }
            $key = get_class($e).' at '.Str::after($e->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$e->getLine();
            if (! Cache::add('error-alert.'.sha1($key), true, now()->addHour())) {
                return;
            }
            $sent = (int) Cache::get('error-alerts-hour', 0);
            if ($sent >= 10) {
                return;
            }
            Cache::put('error-alerts-hour', $sent + 1, now()->addHour());
            $to = config('agent.alert_email') ?: app(\App\Settings\SiteSettings::class)->contact_email;
            if ($to) {
                \Illuminate\Support\Facades\Mail::raw("An error happened on the site:\n\n{$key}\n\nAt ".now()->toDateTimeString().' UTC. The same error will not be emailed again for an hour. The morning email counts them all.', fn ($m) => $m->to($to)->subject('Site error: '.class_basename($e)));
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
