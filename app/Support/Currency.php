<?php

namespace App\Support;

use App\Settings\SiteSettings;

/** Converts between currencies using admin-editable rates (units per 1 USD) and formats for display. */
class Currency
{
    public const SUPPORTED = ['USD', 'EUR', 'GBP', 'PHP', 'INR', 'AED', 'AUD'];

    public static function current(): string
    {
        $c = session('currency', app(SiteSettings::class)->default_currency);

        return in_array($c, self::SUPPORTED, true) ? $c : 'USD';
    }

    public static function convert(float $amount, string $from, ?string $to = null): float
    {
        $rates = app(SiteSettings::class)->fx_rates;
        $to ??= self::current();

        if ($from === $to || ! isset($rates[$from], $rates[$to]) || $rates[$from] == 0) {
            return $amount;
        }

        return $amount / $rates[$from] * $rates[$to];
    }

    public static function format(?float $amount, string $from): ?string
    {
        if ($amount === null) {
            return null;
        }

        $to = self::current();
        $value = self::convert($amount, $from, $to);

        return $to.' '.number_format($value, $value >= 1000 ? 0 : 2);
    }
}
