<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Island;
use App\Models\ScrapeQueue;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Loads scraper output (scrapers/out/leads.csv) into the internal scrape_queue as FACTS ONLY.
 * Leads are never published. Only the approved source sites are accepted, and the two blocked sites are refused outright.
 */
class LeadImporter
{
    public const ALLOWED_HOSTS = ['theluxeguide.com', 'privateislandlistings.com', 'island-seeker.com', 'vladi-private-islands.de', 'islandsproperties.com'];

    public const BLOCKED_HOSTS = ['onepropertee.com', 'mondinion.com'];

    /** The only fields kept. Anything else in the file (descriptions, image links...) is ignored on purpose. */
    public const FACT_FIELDS = ['title', 'country', 'price', 'currency', 'size_ha'];

    /** @var array<string, string>|null country name (lower case) => code */
    private ?array $countryCodes = null;

    /** @return array{summary: array<string, int>, rows: array<int, array{row: int, title: string, status: string, message: string}>} */
    public function run(string $path): array
    {
        $sheet = Excel::toArray(new class implements ToArray, WithHeadingRow
        {
            public function array(array $array): void {}
        }, $path)[0] ?? [];
        $out = ['created' => 0, 'duplicate' => 0, 'rejected' => 0, 'error' => 0];
        $rows = [];
        $seen = $this->knownIslands();

        foreach ($sheet as $i => $raw) {
            $n = $i + 2;
            $url = trim((string) ($raw['source_url'] ?? ''));
            $title = trim((string) ($raw['title'] ?? ''));
            if ($url === '' && $title === '') {
                continue;
            }

            $verdict = $this->check($url);
            if ($verdict !== null) {
                $status = str_starts_with($verdict, 'Refused') ? 'rejected' : 'error';
                $out[$status]++;
                $rows[] = ['row' => $n, 'title' => $title, 'status' => $status, 'message' => $verdict];

                continue;
            }

            if (ScrapeQueue::where('source_url', $url)->exists()) {
                $out['duplicate']++;
                $rows[] = ['row' => $n, 'title' => $title, 'status' => 'duplicate', 'message' => 'Already in the queue.'];

                continue;
            }

            $facts = array_filter(array_intersect_key(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : $v, $raw), array_flip(self::FACT_FIELDS)), fn ($v) => $v !== null && $v !== '');
            // The same island found again on another site, or one we already list, is not a new lead.
            $key = $this->key($title, (string) ($facts['country'] ?? ''));
            if ($key !== null && isset($seen[$key])) {
                $out['duplicate']++;
                $rows[] = ['row' => $n, 'title' => $title, 'status' => 'duplicate', 'message' => $seen[$key]];

                continue;
            }
            if ($key !== null) {
                $seen[$key] = 'Already a lead from another site.';
            }
            ScrapeQueue::create(['source' => (string) parse_url($url, PHP_URL_HOST), 'source_url' => $url, 'facts' => $facts, 'status' => 'new']);
            $out['created']++;
            $rows[] = ['row' => $n, 'title' => $title, 'status' => 'created', 'message' => 'Added as a lead.'];
        }

        return ['summary' => $out, 'rows' => $rows];
    }

    /** @return array<string, string> duplicate key => why it is not new */
    private function knownIslands(): array
    {
        $seen = [];
        foreach (Island::select(['id', 'title', 'country_code'])->cursor() as $island) {
            if ($key = $this->key((string) $island->getTranslation('title', 'en'), (string) $island->country_code)) {
                $seen[$key] = 'Already listed on our site as island #'.$island->id.'.';
            }
        }
        foreach (ScrapeQueue::select(['facts'])->cursor() as $lead) {
            if ($key = $this->key((string) ($lead->facts['title'] ?? ''), (string) ($lead->facts['country'] ?? ''))) {
                $seen[$key] ??= 'Already a lead from another site.';
            }
        }

        return $seen;
    }

    /** Title without words like "island" or "cay", and the country as a two-letter code when we know it; null when the title is empty. */
    private function key(string $title, string $country): ?string
    {
        $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower(preg_replace('/\b(private|island|islands|isle|islet|cay|key)\b/iu', '', $title)));
        $name = trim((string) preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '') {
            return null;
        }
        $this->countryCodes ??= Country::pluck('code', 'name')->mapWithKeys(fn ($code, $name) => [mb_strtolower($name) => $code])->all();
        $country = trim($country);
        $code = strlen($country) === 2 ? strtoupper($country) : ($this->countryCodes[mb_strtolower($country)] ?? mb_strtolower($country));

        return $code.'|'.$name;
    }

    /** @return ?string null when the URL is acceptable, otherwise why not */
    public function check(string $url): ?string
    {
        if (Validator::make(['u' => $url], ['u' => 'required|url|max:255'])->fails()) {
            return 'Invalid or missing source_url.';
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host);

        foreach (self::BLOCKED_HOSTS as $blocked) {
            if ($host === $blocked || str_ends_with($host, '.'.$blocked)) {
                return "Refused: {$blocked} must never be scraped.";
            }
        }

        foreach (self::ALLOWED_HOSTS as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return null;
            }
        }

        return "Refused: {$host} is not one of the approved source sites.";
    }
}
