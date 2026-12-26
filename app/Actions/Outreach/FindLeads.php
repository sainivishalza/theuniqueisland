<?php

namespace App\Actions\Outreach;

use App\Models\Country;
use App\Models\Host;
use App\Models\Island;
use App\Models\OutreachLead;
use App\Models\OutreachSuppression;
use App\Models\Provider;
use App\Models\ScrapeQueue;
use App\Settings\OutreachSettings;
use App\Support\Agent\AgentLog;
use App\Support\Outreach\SiteReader;
use App\Support\Outreach\WebSearch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * One round of finding new island brokers or law firms: a few web searches, then a look at each new firm's own site.
 * Firms already on our site, already found, or that said no are skipped. Nothing is written to anyone here.
 */
class FindLeads
{
    /** Never visited: the two sites the project never touches, and big platforms that are not firms. */
    public const SKIP_DOMAINS = ['onepropertee.com', 'mondinion.com', 'facebook.com', 'instagram.com', 'linkedin.com', 'twitter.com', 'x.com', 'youtube.com',
        'tiktok.com', 'pinterest.com', 'reddit.com', 'quora.com', 'medium.com', 'wikipedia.org', 'wikimedia.org', 'tripadvisor.', 'booking.com', 'airbnb.',
        'expedia.', 'google.', 'yelp.', 'amazon.', 'ebay.', 'craigslist.', 'gumtree.', 'zillow.com', 'realtor.com', 'rightmove.co.uk', 'theguardian.com',
        'nytimes.com', 'forbes.com', 'bbc.', 'cnn.com', 'bloomberg.com', 'gov', 'lawyers.com', 'justia.com', 'avvo.com', 'martindale.com', 'yellowpages.'];

    public function __construct(private WebSearch $search, private SiteReader $reader) {}

    /** @return array{searched: int, found: int, with_email: int, skipped: int, errors: array<int, string>} */
    public function __invoke(string $kind): array
    {
        $settings = app(OutreachSettings::class);
        $result = ['searched' => 0, 'found' => 0, 'with_email' => 0, 'skipped' => 0, 'errors' => []];
        if (! $settings->finder_enabled || ! $this->search->configured()) {
            $result['errors'][] = 'The finder is off or has no search key.';

            return $result;
        }
        $known = $this->knownDomains();
        $sites = 0;
        // With law firms switched off, brokers get their share of each round too.
        $share = $kind === 'broker' && ! $settings->find_lawyers ? 2 : 1;
        foreach ($this->nextSearches($kind, max(1, $settings->searches_per_run) * $share) as [$query, $country]) {
            try {
                $rows = $this->search->search($query);
            } catch (Throwable $e) {
                $result['errors'][] = Str::limit($e->getMessage(), 150);
                break;
            }
            $result['searched']++;
            foreach ($rows as $row) {
                if ($sites >= max(1, $settings->sites_per_run) * $share) {
                    break 2;
                }
                $host = Str::lower((string) parse_url($row['url'], PHP_URL_HOST));
                $domain = preg_replace('/^www\./', '', $host);
                if ($domain === '' || isset($known[$domain]) || $this->skipped($domain)) {
                    $result['skipped']++;

                    continue;
                }
                $known[$domain] = true;
                $sites++;
                $site = $this->reader->read($host);
                if ($site && $kind === 'broker' && ! self::islandBroker($site['titles'], $site['island_sales'])) {
                    // A general estate agent or a site that only names a place called "... Island": kept as skipped, never written to.
                    OutreachLead::create(['kind' => 'broker', 'name' => $site['name'], 'domain' => $domain, 'website' => 'https://'.$host.'/', 'status' => 'not_island', 'found_by' => Str::limit($query, 180, '')]);
                    $result['skipped']++;

                    continue;
                }
                $relevant = $site && ($kind === 'broker' || ($site['legal'] && array_intersect(['property', 'immigration'], $site['services']) !== []));
                if (! $relevant) {
                    $result['skipped']++;

                    continue;
                }
                $lead = OutreachLead::create([
                    'kind' => $kind, 'name' => $site['name'], 'domain' => $domain, 'website' => 'https://'.$host.'/', 'email' => $site['email'], 'email_page' => $site['email_page'],
                    'country_code' => $country, 'services' => $kind === 'lawyer' ? $site['services'] : null, 'listings' => $kind === 'broker' ? $site['titles'] : null,
                    'score' => $kind === 'lawyer' ? OutreachLead::lawyerScore($site['services']) : count($site['titles']),
                    'status' => $site['email'] ? 'found' : 'no_email', 'found_by' => Str::limit($query, 180, ''),
                ]);
                $result['found']++;
                $result['with_email'] += $lead->email ? 1 : 0;
            }
        }
        AgentLog::record('leads_found', null, ['kind' => $kind] + collect($result)->except('errors')->all());

        return $result;
    }

    /** Place names that contain "Island" but say nothing about selling islands. */
    public const PLACE_NAMES = ['long island', 'rhode island', 'staten island', 'vancouver island', 'prince edward island', 'hilton head island', 'marco island',
        'amelia island', 'kiawah island', 'big island', 'south island', 'north island', 'island county', 'island park', 'island city', 'treasure island', 'fire island',
        'mercer island', 'whidbey island', 'bainbridge island', 'galveston island', 'sanibel island', 'kangaroo island', 'phillip island', 'magnetic island'];

    /**
     * A site that sells or rents islands, even if it also sells other property: its own pages speak of selling or renting islands,
     * and at least one of its headings or links names an island once place names like Long Island are taken out.
     * General estate agents, magazines and directories with no island listing are skipped.
     *
     * @param  array<int, string>  $titles
     */
    public static function islandBroker(array $titles, bool $salesPhrase = true): bool
    {
        return $salesPhrase && self::islandTitleCount($titles) >= 1;
    }

    /** @param  array<int, string>  $titles */
    public static function islandTitleCount(array $titles): int
    {
        return collect($titles)->filter(fn ($t) => preg_match('/\b(islands?|isla|islas|île|îles|ile|iles|insel|inseln|isola|isole|atoll|caye?)\b/iu',
            str_ireplace(self::PLACE_NAMES, ' ', (string) $t)))->count();
    }

    /** @return array<int, array{0: string, 1: ?string}> the next searches in turn, so every search gets used over the days */
    public function nextSearches(string $kind, int $count): array
    {
        $settings = app(OutreachSettings::class);
        $all = [];
        if ($kind === 'broker') {
            foreach ($settings->broker_searches as $search) {
                $all[] = [trim($search), null];
            }
        } else {
            $countries = Country::whereIn('code', Island::query()->select('country_code')->distinct())->orderBy('name')->pluck('name', 'code');
            foreach ($countries as $code => $name) {
                foreach ($settings->lawyer_searches as $search) {
                    $all[] = [trim(str_replace('{country}', $name, $search)), $code];
                }
            }
        }
        $all = array_values(array_filter($all, fn ($s) => $s[0] !== ''));
        if ($all === []) {
            return [];
        }
        $cursor = (int) Cache::get('outreach:cursor:'.$kind, 0);
        $picked = [];
        for ($i = 0; $i < min($count, count($all)); $i++) {
            $picked[] = $all[($cursor + $i) % count($all)];
        }
        Cache::forever('outreach:cursor:'.$kind, ($cursor + count($picked)) % count($all));

        return $picked;
    }

    private function skipped(string $domain): bool
    {
        $own = preg_replace('/^www\./', '', Str::lower((string) parse_url(config('app.url'), PHP_URL_HOST)));
        if ($domain === $own || str_ends_with($domain, '.gov') || str_contains($domain, '.gov.')) {
            return true;
        }

        return collect(self::SKIP_DOMAINS)->contains(fn ($skip) => $skip !== 'gov' && ($domain === $skip || str_ends_with($domain, '.'.$skip) || (str_ends_with($skip, '.') && str_contains($domain.'.', $skip))));
    }

    /** @return array<string, true> domains already on our site, already found, or that said no */
    private function knownDomains(): array
    {
        $hostOf = fn (?string $url) => preg_replace('/^www\./', '', Str::lower((string) parse_url((string) $url, PHP_URL_HOST)));
        $domains = OutreachLead::pluck('domain')
            ->merge(Host::whereNotNull('website')->pluck('website')->map($hostOf))
            ->merge(ScrapeQueue::query()->distinct()->pluck('source')->map(fn ($s) => preg_replace('/^www\./', '', Str::lower((string) $s))))
            ->merge(Provider::whereNotNull('source_url')->pluck('source_url')->map($hostOf))
            ->merge(Provider::whereNotNull('email')->pluck('email')->map(fn ($e) => Str::lower(Str::after($e, '@'))))
            ->merge(OutreachSuppression::whereNotNull('domain')->pluck('domain'))
            ->filter();

        return $domains->mapWithKeys(fn ($d) => [$d => true])->all();
    }
}
