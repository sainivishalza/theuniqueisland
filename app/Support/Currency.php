<?php

namespace App\Support;

use App\Settings\SiteSettings;

/** Converts between currencies using admin-editable rates (units per 1 USD) and formats for display. */
class Currency
{
    public const SUPPORTED = ['USD', 'EUR', 'GBP', 'PHP', 'INR', 'AED', 'AUD'];

    public static function current(): string
    {
        $c = session('currency') ?? self::fromBrowser() ?? app(SiteSettings::class)->default_currency;

        return in_array($c, self::SUPPORTED, true) ? $c : 'USD';
    }

    /** The currency of the country in the browser's first language choice, such as en-GB. Null when it does not say one we offer. */
    private static function fromBrowser(): ?string
    {
        $region = strtoupper((string) (explode('_', str_replace('-', '_', request()->getLanguages()[0] ?? ''))[1] ?? ''));

        return match (true) {
            $region === 'GB' => 'GBP', $region === 'PH' => 'PHP', $region === 'IN' => 'INR', $region === 'AE' => 'AED', $region === 'AU' => 'AUD',
            in_array($region, ['AT', 'BE', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PT', 'SI', 'SK'], true) => 'EUR',
            default => null,
        };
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
