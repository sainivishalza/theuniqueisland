<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Imports islands from CSV/XLSX as DRAFTS (never live), with a row-by-row report.
 *
 * Duplicate rules: the same normalised title in the same country, or the same country and coordinates rounded to 2 decimals (about 1 km),
 * either already in the database or earlier in the same file. Duplicates are reported and skipped, never overwritten.
 */
class IslandImporter
{
    /** Columns of the template, in order. */
    public const COLUMNS = [
        'title', 'country_code', 'listing_type', 'region', 'lat', 'lng', 'area_ha', 'island_type', 'ownership_type',
        'sale_price', 'sale_currency', 'rent_price_night', 'rent_currency', 'description', 'source_url', 'video_url', 'asset_source', 'permission_date',
    ];

    /** Who the photos and text of a listing came from. */
    public const ASSET_SOURCES = ['owner', 'broker_feed', 'own_listing', 'licensed_stock'];

    /** When true, every row must say where its material came from and when permission was given. */
    public bool $requirePermission = false;

    public const EXAMPLES = [
        ['Coral Key', 'PH', 'sale', 'Palawan', '10.5123', '119.2051', '12.5', 'ocean', 'torrens_title', '450000', 'USD', '', '', 'Short factual description written by you.', 'https://example.com/listing/coral-key'],
        ['Blue Lagoon Cay', 'FJ', 'rent', 'Yasawa', '-17.0210', '177.3310', '3', 'atoll', 'leasehold', '', '', '900', 'USD', '', ''],
    ];

    /** Picture file names listed in columns photo_1, photo_2 ... by spreadsheet row. @var array<int, array<int, string>> */
    public array $photoNames = [];

    /** Used for rows that do not say it themselves, when the person uploading states it for the whole file. @var array<string, string> */
    public array $defaults = [];

    /** @var array<string, int> */
    private array $existingIds = [];

    /** A draft with no photos yet, and not already promised to somebody else. */
    private function waitingDraft(?int $id, ?int $hostId): ?Island
    {
        $island = $id ? Island::with('media')->find($id) : null;

        return $island && $island->status === 'draft' && $island->getMedia('photos')->isEmpty() && ($island->host_id === null || $island->host_id === $hostId) ? $island : null;
    }

    /** Islands created or filled in by the last real run, by spreadsheet row, so photos can be attached to them. @var array<int, Island> */
    public array $createdIslands = [];

    /**
     * @return array{summary: array<string, int>, rows: array<int, array{row: int, title: string, status: string, message: string}>}
     */
    public function run(string $path, bool $dryRun = true, ?int $hostId = null): array
    {
        $sheet = Excel::toArray(new class implements ToArray, WithHeadingRow
        {
            public function array(array $array): void {}
        }, $path)[0] ?? [];

        $seen = $this->existingKeys();
        $report = ['created' => 0, 'updated' => 0, 'valid' => 0, 'duplicate' => 0, 'error' => 0, 'rows' => []];

        foreach ($sheet as $i => $raw) {
            $row = $i + 2; // heading is row 1
            $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_intersect_key($raw, array_flip(self::COLUMNS)));
            $data = array_filter($data, fn ($v) => $v !== null && $v !== '');

            if ($data === []) {
                continue; // blank line
            }
            $data += $this->defaults;
            $photos = array_filter($raw, fn ($value, $key) => preg_match('/^photo_\d+$/', (string) $key) && trim((string) $value) !== '', ARRAY_FILTER_USE_BOTH);
            $this->photoNames[$row] = array_values(array_map(fn ($value) => basename(trim((string) $value)), $photos));

            $title = (string) ($data['title'] ?? '');
            $validator = Validator::make($data, $this->rules());

            if ($validator->fails()) {
                $report = $this->add($report, $row, $title, 'error', implode(' ', $validator->errors()->all()));

                continue;
            }

            $keys = $this->keys($data);
            if ($hit = collect($keys)->first(fn ($k) => isset($seen[$k]))) {
                // A pack with a broker's permission fills in the hidden draft that was waiting for it.
                if ($this->requirePermission && ($draft = $this->waitingDraft($this->existingIds[$hit] ?? null, $hostId))) {
                    if (! $dryRun) {
                        $draft->update(collect($this->attributes($data, $hostId ?? $draft->host_id))->except(['status', 'title', 'tagline'])
                            ->reject(fn ($value, $key) => $key === 'description' && ($value['en'] ?? '') === '')->all());
                        $this->createdIslands[$row] = $draft;
                    }
                    unset($this->existingIds[$hit]); // one row per draft
                    $report = $this->add($report, $row, $title, $dryRun ? 'valid' : 'updated', $dryRun ? "Would fill in draft #{$draft->id}." : "Filled in draft #{$draft->id}.");

                    continue;
                }
                $report = $this->add($report, $row, $title, 'duplicate', $seen[$hit]);

                continue;
            }
            foreach ($keys as $k) {
                $seen[$k] = "Same as row {$row} earlier in this file.";
            }

            if ($dryRun) {
                $report = $this->add($report, $row, $title, 'valid', 'Would be imported as a draft.');

                continue;
            }

            $this->createdIslands[$row] = Island::create($this->attributes($data, $hostId));
            $report = $this->add($report, $row, $title, 'created', 'Imported as a draft.');
        }

        return ['summary' => collect($report)->except('rows')->all(), 'rows' => $report['rows']];
    }

    /** @param array<int, array{row: int, title: string, status: string, message: string}> $rows */
    public static function reportCsv(array $rows): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['row', 'title', 'status', 'message']);
        foreach ($rows as $r) {
            fputcsv($out, SpreadsheetSafe::row([$r['row'], $r['title'], $r['status'], $r['message']]));
        }
        rewind($out);

        return stream_get_contents($out);
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'title' => 'required|string|max:160',
            'country_code' => 'required|string|size:2|exists:countries,code',
            'listing_type' => ['nullable', IslandVocab::in('LISTING_TYPES')],
            'region' => 'nullable|string|max:120',
            'lat' => 'nullable|numeric|between:-90,90|required_with:lng',
            'lng' => 'nullable|numeric|between:-180,180|required_with:lat',
            'area_ha' => 'nullable|numeric|min:0.01|max:1000000',
            'island_type' => ['nullable', IslandVocab::in('ISLAND_TYPES')],
            'ownership_type' => ['nullable', IslandVocab::in('OWNERSHIP_TYPES')],
            'sale_price' => 'nullable|numeric|min:1', 'sale_currency' => ['nullable', Rule::in(Currency::SUPPORTED)],
            'rent_price_night' => 'nullable|numeric|min:1', 'rent_currency' => ['nullable', Rule::in(Currency::SUPPORTED)],
            'description' => 'nullable|string|max:8000',
            'source_url' => 'nullable|url|max:255',
            'video_url' => 'nullable|url:https|max:500',
            'asset_source' => [$this->requirePermission ? 'required' : 'nullable', Rule::in(self::ASSET_SOURCES)],
            'permission_date' => [$this->requirePermission ? 'required' : 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /** @param array<string, mixed> $d @return array<string, mixed> */
    private function attributes(array $d, ?int $hostId): array
    {
        return [
            'host_id' => $hostId, 'title' => ['en' => $d['title']], 'description' => ['en' => $d['description'] ?? ''], 'tagline' => ['en' => ''],
            'listing_type' => $d['listing_type'] ?? (isset($d['rent_price_night']) && ! isset($d['sale_price']) ? 'rent' : 'sale'),
            'status' => 'draft', 'country_code' => strtoupper($d['country_code']),
        ] + collect($d)->only(['region', 'lat', 'lng', 'area_ha', 'island_type', 'ownership_type', 'sale_price', 'sale_currency', 'rent_price_night', 'rent_currency', 'source_url', 'video_url', 'asset_source', 'permission_date'])->all();
    }

    /** @param array<string, mixed> $d @return array<int, string> */
    private function keys(array $d): array
    {
        $cc = strtoupper($d['country_code']);
        $keys = ['t:'.$cc.'|'.$this->normalise($d['title'])];
        if (isset($d['lat'], $d['lng'])) {
            $keys[] = 'c:'.$cc.'|'.round((float) $d['lat'], 2).'|'.round((float) $d['lng'], 2);
        }

        return $keys;
    }

    /** @return array<string, string> key => human explanation */
    private function existingKeys(): array
    {
        $seen = [];
        foreach (Island::select(['id', 'title', 'country_code', 'lat', 'lng'])->cursor() as $i) {
            $title = $i->getTranslation('title', 'en');
            $why = "Already exists: \"{$title}\" (island #{$i->id}).";
            foreach ($this->keys(['title' => $title, 'country_code' => (string) $i->country_code, 'lat' => $i->lat, 'lng' => $i->lng]) as $k) {
                $seen[$k] = $why;
                $this->existingIds[$k] = $i->id;
            }
        }

        return $seen;
    }

    private function normalise(string $title): string
    {
        return preg_replace('/\s+/', ' ', trim(mb_strtolower(preg_replace('/\b(island|isle|cay|key)\b/iu', '', $title))));
    }

    /** @param array<string, mixed> $report @return array<string, mixed> */
    private function add(array $report, int $row, string $title, string $status, string $message): array
    {
        $report[$status]++;
        $report['rows'][] = ['row' => $row, 'title' => $title, 'status' => $status, 'message' => $message];

        return $report;
    }
}
