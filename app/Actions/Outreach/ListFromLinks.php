<?php

namespace App\Actions\Outreach;

use App\Actions\Islands\QuickListing;
use App\Models\Country;
use App\Models\Island;
use App\Models\OutreachLead;
use App\Support\Currency;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * A broker sent the links to their listings and asked us to add them. Each page is read under the same rules as the broker's own
 * "fill the form" button (their site only, robots.txt, facts only, our own words, no photos) and waits as "pending" for staff.
 */
class ListFromLinks
{
    public const AT_ONCE = 5;

    public function __construct(private DraftFromLink $draft, private QuickListing $list) {}

    /**
     * @param  array<int, string>  $links
     * @return array{added: int, problems: array<int, string>}
     */
    public function __invoke(OutreachLead $lead, array $links): array
    {
        $result = ['added' => 0, 'problems' => []];
        foreach (array_slice(array_values(array_unique(array_filter(array_map('trim', $links)))), 0, self::AT_ONCE) as $link) {
            try {
                if (Island::where('source_url', $link)->exists()) {
                    throw new RuntimeException('Already on the site.');
                }
                $data = ($this->draft)($lead, $link);
                $country = Country::whereRaw('lower(code) = ?', [Str::lower($data['country_code'] ?? '')])->orWhereRaw('lower(name) = ?', [Str::lower($data['country_code'] ?? '')])->value('code');
                if (blank($data['island_name'] ?? null) || ! $country) {
                    throw new RuntimeException('The island name or country was not found on the page.');
                }
                $price = (float) preg_replace('/[^0-9.]/', '', (string) ($data['price'] ?? ''));
                $currency = Str::upper($data['currency'] ?? '');
                $island = ($this->list)($lead->refresh(), [
                    'island_name' => $data['island_name'], 'listing_type' => ($data['listing_type'] ?? '') === 'rent' ? 'rent' : 'sale', 'country_code' => $country,
                    'region' => $data['region'] ?? null, 'area_ha' => is_numeric($data['area_ha'] ?? null) ? (float) $data['area_ha'] : null,
                    'price' => $price > 0 ? $price : null, 'currency' => in_array($currency, Currency::SUPPORTED, true) ? $currency : 'USD',
                    'description' => $data['description'] ?? '', 'contact_name' => $lead->name, 'contact_email' => (string) $lead->email,
                ], [], signInLink: false);
                $island->forceFill(['source_url' => Str::limit($link, 250, '')])->saveQuietly();
                $result['added']++;
            } catch (RuntimeException $e) {
                $result['problems'][] = Str::limit($link, 70).': '.$e->getMessage();
            }
        }

        return $result;
    }
}
