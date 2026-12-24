<?php

namespace App\Support;

use App\Models\CallbackRequest;
use App\Settings\SiteSettings;
use Illuminate\Support\Carbon;

/** The free call times for the next two weeks: "Y-m-d H:i" => what the visitor reads. Sundays are left out; a booked time is not offered again. */
class Slots
{
    /** @return array<string, string> */
    public static function open(): array
    {
        $site = app(SiteSettings::class);
        $zone = $site->booking_timezone;
        $taken = CallbackRequest::where('status', '!=', 'spam')->whereNotNull('slot')->where('slot', '>=', now($zone)->format('Y-m-d'))->pluck('slot')->flip();
        $out = [];
        for ($day = 0; $day <= 14; $day++) {
            $date = now($zone)->startOfDay()->addDays($day);
            if ($date->isSunday()) {
                continue;
            }
            foreach ($site->booking_times as $time) {
                if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                    continue;
                }
                $key = $date->format('Y-m-d').' '.$time;
                if (! isset($taken[$key]) && Carbon::parse($key, $zone)->isAfter(now()->addHours(2))) {
                    $out[$key] = $date->format('D j M').', '.$time.' ('.$zone.')';
                }
            }
        }

        return $out;
    }
}
