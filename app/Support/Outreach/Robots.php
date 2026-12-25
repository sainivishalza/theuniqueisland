<?php

namespace App\Support\Outreach;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Reads a site's robots.txt and says whether our finder may open a page. A site whose robots.txt cannot be read because of a server error is left alone. */
class Robots
{
    public const AGENT = 'TheUniqueIslandBot';

    public static function userAgent(): string
    {
        return self::AGENT.'/1.0 (+'.url('/').')';
    }

    public function allowed(string $url): bool
    {
        $parts = parse_url($url);
        if (! isset($parts['host']) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return false;
        }
        $origin = $parts['scheme'].'://'.strtolower($parts['host']);
        $rules = Cache::remember('robots:'.md5($origin), now()->addDay(), fn () => $this->rules($origin));
        if ($rules === ['blocked']) {
            return false;
        }
        $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
        $best = null;
        foreach ($rules as [$allow, $pattern]) {
            if ($pattern === '' || ! preg_match($this->regex($pattern), $path)) {
                continue;
            }
            if ($best === null || strlen($pattern) > strlen($best[1]) || (strlen($pattern) === strlen($best[1]) && $allow)) {
                $best = [$allow, $pattern];
            }
        }

        return $best === null || $best[0];
    }

    /** @return array<int, array{0: bool, 1: string}>|array{0: string} */
    private function rules(string $origin): array
    {
        try {
            $response = Http::timeout(8)->withUserAgent(self::userAgent())->get($origin.'/robots.txt');
        } catch (Throwable) {
            return ['blocked'];
        }
        if ($response->serverError()) {
            return ['blocked'];
        }
        if (! $response->successful()) {
            return [];
        }

        return $this->parse(substr($response->body(), 0, 500000));
    }

    /** The rules for our agent when the file names it, else those for every agent. */
    public function parse(string $text): array
    {
        $groups = [];
        $agents = [];
        $inRules = false;
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));
            if (! str_contains($line, ':')) {
                continue;
            }
            [$field, $value] = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);
            if ($field === 'user-agent') {
                if ($inRules) {
                    $agents = [];
                    $inRules = false;
                }
                $agents[] = strtolower($value);
                foreach ($agents as $agent) {
                    $groups[$agent] ??= [];
                }
            } elseif (in_array($field, ['allow', 'disallow'], true)) {
                $inRules = true;
                foreach ($agents as $agent) {
                    $groups[$agent][] = [$field === 'allow', $value];
                }
            }
        }
        foreach ($groups as $agent => $rules) {
            if ($agent !== '*' && str_contains(strtolower(self::AGENT), $agent)) {
                return $rules;
            }
        }

        return $groups['*'] ?? [];
    }

    private function regex(string $pattern): string
    {
        $anchored = str_ends_with($pattern, '$');
        $body = str_replace('\*', '.*', preg_quote(rtrim($pattern, '$'), '/'));

        return '/^'.$body.($anchored ? '$' : '').'/';
    }
}
