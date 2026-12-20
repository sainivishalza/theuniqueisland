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

    /**
     * SQL for a listing's price turned into one currency, so prices in different currencies can be compared and sorted.
     * The column names come from our own code, never from a visitor.
     *
     * @return array{0: string, 1: array<int, string|float>} expression and its bindings
     */
    public static function priceSql(string $price, string $currency, string $to): array
    {
        $rates = app(SiteSettings::class)->fx_rates;
        $cases = '';
        $bindings = [];
        foreach (self::SUPPORTED as $from) {
            if ($from !== $to && ! empty($rates[$from]) && isset($rates[$to])) {
                $cases .= " when ? then {$price} * ?";
                array_push($bindings, $from, (float) $rates[$to] / (float) $rates[$from]);
            }
        }

        return [$cases === '' ? $price : "(case {$currency}{$cases} else {$price} end)", $bindings];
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
