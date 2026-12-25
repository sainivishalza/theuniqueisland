<?php

namespace App\Support\Outreach;

use App\Settings\OutreachSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/** Asks the search service chosen in Admin (Serper, Brave or Tavily) for web results. Only the address and title of each result are kept. */
class WebSearch
{
    public const PROVIDERS = ['serper' => 'Serper (Google results)', 'brave' => 'Brave Search', 'tavily' => 'Tavily'];

    public function configured(): bool
    {
        return filled(app(OutreachSettings::class)->search_api_key);
    }

    /** @return array<int, array{url: string, title: string}> */
    public function search(string $query, int $count = 10): array
    {
        $settings = app(OutreachSettings::class);
        $key = trim((string) $settings->search_api_key);
        if ($key === '') {
            throw new RuntimeException('No search key is saved yet.');
        }
        $provider = $settings->search_provider;
        $response = match ($provider) {
            'brave' => Http::timeout(15)->acceptJson()->withHeaders(['X-Subscription-Token' => $key])->get('https://api.search.brave.com/res/v1/web/search', ['q' => $query, 'count' => $count]),
            'tavily' => Http::timeout(20)->acceptJson()->withToken($key)->post('https://api.tavily.com/search', ['query' => $query, 'max_results' => $count]),
            default => Http::timeout(15)->acceptJson()->withHeaders(['X-API-KEY' => $key])->post('https://google.serper.dev/search', ['q' => $query, 'num' => $count]),
        };
        if (! $response->successful()) {
            throw new RuntimeException('The search service answered with error '.$response->status().'.');
        }
        $rows = match ($provider) {
            'brave' => $response->json('web.results', []),
            'tavily' => $response->json('results', []),
            default => $response->json('organic', []),
        };

        return collect(is_array($rows) ? $rows : [])
            ->map(fn ($row) => ['url' => (string) ($row['url'] ?? $row['link'] ?? ''), 'title' => Str::limit(trim(strip_tags((string) ($row['title'] ?? ''))), 150, '')])
            ->filter(fn (array $row) => preg_match('#^https?://#i', $row['url']) === 1)->values()->all();
    }
}
