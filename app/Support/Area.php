<?php

namespace App\Support;

/** Island sizes in the unit the visitor picked. Stored in hectares. */
class Area
{
    public const UNITS = ['ha', 'acres'];

    public static function current(): string
    {
        return session('units') === 'acres' ? 'acres' : 'ha';
    }

    public static function format(mixed $hectares): ?string
    {
        if (! $hectares) {
            return null;
        }
        $value = self::current() === 'acres' ? (float) $hectares * 2.47105 : (float) $hectares;

        return rtrim(rtrim(number_format($value, $value < 1 ? 2 : 1), '0'), '.').' '.self::current();
    }
}
