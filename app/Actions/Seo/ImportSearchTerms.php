<?php

namespace App\Actions\Seo;

use App\Models\SearchTerm;
use Illuminate\Support\Str;
use RuntimeException;

/** Reads the "Queries.csv" or "Pages.csv" file from a Search Console export. A new upload replaces the earlier rows of the same kind. */
class ImportSearchTerms
{
    public function __invoke(string $path): int
    {
        $stream = fopen($path, 'r');
        $head = array_map(fn ($h) => Str::lower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($stream, escape: '') ?: []);
        $kind = match (true) {
            str_contains($head[0] ?? '', 'quer') => 'query',
            str_contains($head[0] ?? '', 'page') => 'page',
            default => null,
        };
        $columns = array_flip($head);
        if (! $kind || ! isset($columns['clicks'], $columns['impressions'], $columns['position'])) {
            throw new RuntimeException('This is not a Queries.csv or Pages.csv file from Search Console.');
        }
        $rows = [];
        while (($line = fgetcsv($stream, escape: '')) !== false && count($rows) < 1000) {
            if (count($line) < count($head) || trim((string) $line[0]) === '') {
                continue;
            }
            $rows[] = ['kind' => $kind, 'term' => Str::limit(trim($line[0]), 250, ''), 'clicks' => (int) $line[$columns['clicks']], 'impressions' => (int) $line[$columns['impressions']], 'position' => (float) $line[$columns['position']], 'created_at' => now(), 'updated_at' => now()];
        }
        fclose($stream);
        SearchTerm::where('kind', $kind)->delete();
        foreach (array_chunk($rows, 200) as $chunk) {
            SearchTerm::insert($chunk);
        }

        return count($rows);
    }
}
