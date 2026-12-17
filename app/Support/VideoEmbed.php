<?php

namespace App\Support;

/**
 * Turns a YouTube or Vimeo link into the address of its privacy-friendly embed (YouTube's no-cookie player, Vimeo's player).
 * Interface: `embedUrl(?string) -> ?string`; anything else (another site, a made-up address) returns null and the page shows a plain link.
 * Only an ID made of letters, digits, dashes and underscores is accepted, so nothing from the host's text reaches the iframe address.
 */
class VideoEmbed
{
    public static function embedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parts = parse_url(trim($url));
        $host = strtolower(preg_replace('/^www\./', '', $parts['host'] ?? ''));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }

        $youtube = match (true) {
            $host === 'youtu.be' => ltrim($path, '/'),
            in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com'], true) => match (true) {
                $path === '/watch' => $query['v'] ?? null,
                (bool) preg_match('#^/(embed|shorts|live)/([^/]+)#', $path, $m) => $m[2],
                default => null,
            },
            default => null,
        };

        if (is_string($youtube) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $youtube)) {
            return "https://www.youtube-nocookie.com/embed/{$youtube}";
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('#/(\d{5,12})(?:$|/)#', $path, $m)) {
            return "https://player.vimeo.com/video/{$m[1]}";
        }

        return null;
    }
}
