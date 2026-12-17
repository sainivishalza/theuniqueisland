<?php

namespace App\Support;

use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Keeps the currency table (units per 1 USD) up to date from a free daily feed.
 *
 * Interface: `refresh() -> array{ok: bool, message: string}`. Never throws and never leaves the table half-updated:
 * on any problem (network, bad data, a currency missing, a rate that moved more than 50% in a day) the existing rates stay and the message says why.
 * No user data is sent: it is a plain GET for USD rates. The feed asks for attribution (shown in the site footer).
 */
class ExchangeRates
{
    public const URL = 'https://open.er-api.com/v6/latest/USD';

    /** A real daily move is a few percent. More than this means the feed is wrong, so we keep what we have. */
    public const MAX_CHANGE = 0.5;

    /** @return array{ok: bool, message: string} */
    public function refresh(): array
    {
        $site = app(SiteSettings::class);

        try {
            $response = Http::timeout(10)->acceptJson()->get(self::URL);
        } catch (Throwable) {
            return ['ok' => false, 'message' => 'Could not reach the rate feed; rates unchanged.'];
        }

        $feed = $response->successful() ? $response->json() : null;

        if (($feed['result'] ?? null) !== 'success' || ! is_array($feed['rates'] ?? null)) {
            return ['ok' => false, 'message' => 'The rate feed answered with something unexpected; rates unchanged.'];
        }

        $new = [];
        foreach ($site->fx_rates as $code => $old) {
            $rate = $code === 'USD' ? 1.0 : ($feed['rates'][$code] ?? null);

            if (! is_numeric($rate) || (float) $rate <= 0) {
                return ['ok' => false, 'message' => "The feed has no usable rate for {$code}; rates unchanged."];
            }

            if ($code !== 'USD' && abs((float) $rate - (float) $old) / max((float) $old, 0.0001) > self::MAX_CHANGE) {
                return ['ok' => false, 'message' => "The rate for {$code} moved more than ".(self::MAX_CHANGE * 100).'% ('.$old.' to '.$rate.'); rates unchanged.'];
            }

            $new[$code] = round((float) $rate, 4);
        }

        $site->fx_rates = $new;
        $site->fx_updated_at = now()->toIso8601String();
        $site->save();

        return ['ok' => true, 'message' => 'Rates updated for '.implode(', ', array_keys($new)).'.'];
    }
}
