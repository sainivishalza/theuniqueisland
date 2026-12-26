<?php

namespace App\Support\Seo;

use App\Models\Island;
use App\Support\Currency;
use Illuminate\Support\Collection;

/** What the live listings ask, for the pages that answer "what does an island cost". Demo listings are left out. */
class PriceFacts
{
    /** @return Collection<int, array{country: string, usd: float}> */
    public static function asking(?string $countryCode = null): Collection
    {
        return Island::live()->where('is_private', false)->where('is_demo', false)->where('sale_price', '>', 0)
            ->when($countryCode, fn ($q) => $q->where('country_code', $countryCode))->get(['country_code', 'sale_price', 'sale_currency'])
            ->map(fn (Island $i) => ['country' => (string) $i->country_code, 'usd' => (float) Currency::convert((float) $i->sale_price, $i->sale_currency ?: 'USD', 'USD')]);
    }
}
