<?php

namespace App\Actions\Hosts;

use App\Models\Country;
use App\Models\Host;
use App\Models\Island;
use App\Support\Currency;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Reads a broker's CSV or XML list and keeps their listings up to date: price and sold status on islands we already have,
 * and new ones added as "pending" for staff to check. Columns: ref, title, country_code, listing_type, region, area_ha, price, currency, status, description.
 * Photos are never taken from a feed.
 */
class SyncListingFeed
{
    public const MOST = 500;

    /** @return array{created: int, updated: int, skipped: int} */
    public function __invoke(Host $host): array
    {
        if ($host->permission_status !== 'agreed' || ! str_starts_with((string) $host->feed_url, 'https://')) {
            throw new RuntimeException('The broker has not agreed yet, or the feed address does not start with https://.');
        }
        $response = Http::timeout(20)->withOptions(['allow_redirects' => false])->get($host->feed_url);
        if (! $response->successful() || strlen($response->body()) > 2_000_000) {
            throw new RuntimeException('The feed could not be read (HTTP '.$response->status().').');
        }
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];
        $countries = Country::pluck('code')->map(fn ($code) => strtoupper($code))->all();
        foreach (array_slice($this->rows($response->body()), 0, self::MOST) as $row) {
            $ref = Str::limit(trim((string) ($row['ref'] ?? '')), 80, '');
            $price = is_numeric($row['price'] ?? null) && $row['price'] > 0 ? (float) $row['price'] : null;
            $currency = in_array(strtoupper((string) ($row['currency'] ?? '')), Currency::SUPPORTED, true) ? strtoupper($row['currency']) : 'USD';
            $sold = Str::lower(trim((string) ($row['status'] ?? ''))) === 'sold';
            if ($ref === '') {
                $result['skipped']++;

                continue;
            }
            $island = Island::where('host_id', $host->id)->where('external_ref', $ref)->first();
            if ($island) {
                $priceField = $island->listing_type === 'rent' ? ['rent_price_night', 'rent_currency'] : ['sale_price', 'sale_currency'];
                $changes = $price !== null ? [$priceField[0] => $price, $priceField[1] => $currency] : [];
                if ($sold && in_array($island->status, ['live', 'paused'], true)) {
                    $changes['status'] = 'sold';
                }
                $island->fill($changes);
                if ($island->isDirty()) {
                    $island->save();
                    $result['updated']++;
                }

                continue;
            }
            $title = Str::limit(trim((string) ($row['title'] ?? '')), 120, '');
            $country = strtoupper(trim((string) ($row['country_code'] ?? '')));
            if ($sold || $title === '' || ! in_array($country, $countries, true) || Island::where('country_code', $country)->where('title->en', $title)->exists()) {
                $result['skipped']++;

                continue;
            }
            $rent = Str::lower((string) ($row['listing_type'] ?? '')) === 'rent';
            Island::create([
                'host_id' => $host->id, 'external_ref' => $ref, 'title' => ['en' => $title], 'description' => ['en' => Str::limit(trim((string) ($row['description'] ?? '')), 3000, '')],
                'listing_type' => $rent ? 'rent' : 'sale', 'status' => 'pending', 'country_code' => $country, 'region' => Str::limit((string) ($row['region'] ?? ''), 120, '') ?: null,
                'area_ha' => is_numeric($row['area_ha'] ?? null) ? (float) $row['area_ha'] : null,
                'sale_price' => $rent ? null : $price, 'sale_currency' => $rent ? 'USD' : $currency,
                'rent_price_night' => $rent ? $price : null, 'rent_currency' => $rent ? $currency : 'USD',
                'asset_source' => 'broker_feed', 'permission_date' => $host->permission_at ?? today(),
            ]);
            $result['created']++;
        }

        return $result;
    }

    /** @return array<int, array<string, string>> */
    private function rows(string $body): array
    {
        $body = trim(preg_replace('/^\xEF\xBB\xBF/', '', $body));
        if (str_starts_with($body, '<')) {
            $xml = simplexml_load_string($body, options: LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if (! $xml) {
                throw new RuntimeException('The XML feed could not be understood.');
            }
            $rows = [];
            foreach ($xml->children() as $item) {
                $rows[] = array_map(fn ($value) => (string) $value, iterator_to_array($item->children()));
            }

            return $rows;
        }
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $body);
        rewind($stream);
        $head = array_map(fn ($h) => Str::lower(trim((string) $h)), fgetcsv($stream, escape: '') ?: []);
        $rows = [];
        while (($line = fgetcsv($stream, escape: '')) !== false) {
            if (count($line) === count($head)) {
                $rows[] = array_combine($head, $line);
            }
        }
        fclose($stream);

        return $rows;
    }
}
