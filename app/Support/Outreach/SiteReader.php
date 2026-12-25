<?php

namespace App\Support\Outreach;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reads a firm's own public pages (home page and up to two contact or about pages), only where robots.txt allows.
 * It keeps facts only: the firm's name, a role address such as info@ on the firm's own domain, a few listing titles and which services it mentions.
 * Personal addresses, free mail addresses and anything behind a login are never taken.
 */
class SiteReader
{
    /** Role addresses a firm publishes to be contacted, most preferred first. */
    public const ROLES = ['info', 'sales', 'enquiries', 'enquiry', 'inquiries', 'inquiry', 'contact', 'contacts', 'hello', 'office', 'mail', 'team', 'general',
        'business', 'partners', 'partnerships', 'properties', 'property', 'realestate', 'islands', 'listings', 'legal', 'law', 'lawyers', 'immigration', 'reception', 'admin'];

    public const FREE_MAIL = ['gmail.', 'googlemail.', 'yahoo.', 'hotmail.', 'outlook.', 'live.', 'msn.', 'aol.', 'icloud.', 'me.com', 'mac.com', 'proton', 'gmx.', 'mail.ru', 'yandex.', 'qq.com', '163.com', '126.com', 'zoho.'];

    public function __construct(private Robots $robots) {}

    /** @return array{name: string, email: ?string, email_page: ?string, titles: array<int, string>, services: array<int, string>, island: bool, island_sales: bool, legal: bool}|null */
    public function read(string $host): ?array
    {
        $home = 'https://'.$host.'/';
        $first = $this->fetch($home);
        if ($first === null) {
            return null;
        }
        [$html, $base] = $first;
        $pages = [$base => $html];
        foreach ($this->contactLinks($html, $base) as $link) {
            if (count($pages) >= 3) {
                break;
            }
            if (! isset($pages[$link]) && ($page = $this->fetch($link))) {
                $pages[$link] = $page[0];
            }
        }
        $email = null;
        $emailPage = null;
        $titles = [];
        $text = '';
        foreach ($pages as $url => $page) {
            $text .= ' '.Str::lower($this->text($page));
            if ($email === null && ($found = $this->roleAddress($page, $host))) {
                [$email, $emailPage] = [$found, $url];
            }
            $titles = array_merge($titles, $this->islandTitles($page));
        }
        $services = array_keys(array_filter([
            'property' => preg_match('/real estate|property|properties|conveyanc|land title|title transfer/', $text),
            'immigration' => preg_match('/immigration|visa|residency|citizenship/', $text),
            'company' => preg_match('/company formation|incorporation|company setup|company registration|business setup|corporate law/', $text),
        ]));

        return [
            'name' => $this->name($html, $host), 'email' => $email, 'email_page' => $emailPage,
            'titles' => array_slice(array_values(array_unique($titles)), 0, 8), 'services' => $services,
            'island' => str_contains($text, 'island'), 'island_sales' => (bool) preg_match('/private islands?|islands? for (sale|rent)|island (real estate|propert|broker|specialist)|buy an island|own an island|islas? en venta|îles? à vendre|inseln? zu verkaufen|isole? in vendita/u', $text), 'legal' => (bool) preg_match('/\b(law|lawyer|lawyers|attorney|attorneys|solicitor|solicitors|advocate|advocates|legal|notary)\b/', $text),
        ];
    }

    /** @return array{0: string, 1: string}|null the page and the address it came from */
    private function fetch(string $url): ?array
    {
        if (! $this->robots->allowed($url)) {
            return null;
        }
        try {
            $response = Http::timeout(10)->withUserAgent(Robots::userAgent())->withOptions(['allow_redirects' => ['max' => 3]])->get($url);
        } catch (Throwable) {
            return null;
        }
        if (! $response->successful() || ! str_contains(Str::lower((string) $response->header('Content-Type')), 'html')) {
            return null;
        }
        // A redirect to another site is not followed further: that site's robots.txt was never read.
        $landed = preg_replace('/^www\./', '', Str::lower((string) $response->effectiveUri()?->getHost()));
        if ($landed !== '' && $landed !== preg_replace('/^www\./', '', Str::lower((string) parse_url($url, PHP_URL_HOST)))) {
            return null;
        }

        return [substr($response->body(), 0, 1500000), $url];
    }

    /** @return array<int, string> */
    private function contactLinks(string $html, string $base): array
    {
        $host = parse_url($base, PHP_URL_HOST);
        $links = [];
        foreach ($this->xpath($html)?->query('//a[@href]') ?? [] as $a) {
            $href = trim((string) $a->getAttribute('href'));
            $label = Str::lower($a->textContent.' '.$href);
            if (! preg_match('/contact|about|enquir|inquir|get-in-touch|kontakt|contacto/', $label) || str_starts_with($href, 'mailto:')) {
                continue;
            }
            $url = str_starts_with($href, 'http') ? $href : rtrim($base, '/').'/'.ltrim($href, '/');
            $url = strtok($url, '#');
            if (parse_url($url, PHP_URL_HOST) === $host && str_starts_with($url, 'https://')) {
                $links[] = $url;
            }
        }

        return array_slice(array_values(array_unique($links)), 0, 4);
    }

    /** A role address on the firm's own domain, never a free mail or personal one. */
    public function roleAddress(string $html, string $host): ?string
    {
        preg_match_all('/(?:mailto:)?([a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,})/i', html_entity_decode(urldecode($html)), $found);
        $site = preg_replace('/^www\./', '', Str::lower($host));
        $best = null;
        foreach (array_unique(array_map('strtolower', $found[1])) as $email) {
            [$local, $domain] = explode('@', $email, 2);
            $onSite = $domain === $site || str_ends_with($domain, '.'.$site) || str_ends_with($site, '.'.$domain);
            $free = collect(self::FREE_MAIL)->contains(fn ($f) => str_contains($domain, $f));
            $rank = array_search(preg_replace('/[\d._-]+$/', '', $local), self::ROLES, true);
            if ($onSite && ! $free && $rank !== false && ($best === null || $rank < $best[0])) {
                $best = [$rank, $email];
            }
        }

        return $best[1] ?? null;
    }

    /** @return array<int, string> short headings or link texts that name an island */
    private function islandTitles(string $html): array
    {
        $titles = [];
        foreach ($this->xpath($html)?->query('//h1|//h2|//h3|//h4|//a') ?? [] as $node) {
            $t = trim(preg_replace('/\s+/', ' ', $node->textContent));
            if (mb_strlen($t) >= 6 && mb_strlen($t) <= 100 && preg_match('/\b(island|isla|ile|île|insel|isola|cay|caye|key|atoll)\b/iu', $t) && ! preg_match('/@|https?:|privacy|cookie/i', $t)) {
                $titles[] = $t;
            }
        }

        return $titles;
    }

    private function name(string $html, string $host): string
    {
        $xpath = $this->xpath($html);
        $name = trim((string) ($xpath?->query('//meta[@property="og:site_name"]/@content')->item(0)?->nodeValue ?? ''));
        if ($name === '') {
            $name = trim(preg_split('/\s+[|\-–—]\s+/u', trim((string) ($xpath?->query('//title')->item(0)?->textContent ?? '')))[0] ?? '');
        }

        return Str::limit($name !== '' ? $name : $host, 150, '');
    }

    private function text(string $html): string
    {
        return preg_replace('/\s+/', ' ', html_entity_decode(preg_replace('/<[^>]*>/', ' ', (string) preg_replace('#<(script|style)[^>]*>.*?</\1>#is', ' ', $html))));
    }

    private function xpath(string $html): ?DOMXPath
    {
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? new DOMXPath($doc) : null;
    }
}
