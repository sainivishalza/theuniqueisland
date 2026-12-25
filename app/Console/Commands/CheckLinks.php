<?php

namespace App\Console\Commands;

use App\Models\Island;
use App\Models\Page;
use App\Settings\SiteSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Looks, once a week, for links in guides that no longer work, for live listings that are missing basics, and for slow or heavy main pages. Reports only; changes nothing. */
class CheckLinks extends Command
{
    protected $signature = 'links:check';

    protected $description = 'Email a list of broken links, incomplete live listings and slow pages';

    /** A page is reported when it takes longer than this many seconds to load on the server, or weighs more than this many kilobytes. */
    public const SLOW_SECONDS = 2.5;

    public const HEAVY_KB = 800;

    public function handle(SiteSettings $site): int
    {
        $urls = Page::where('is_published', true)->get()->flatMap(fn (Page $p) => collect($p->blocks)->flatMap(fn ($b) => $this->links((string) json_encode($b))))->unique()->take(120)->values();
        $broken = [];
        $unreached = []; // some sites refuse this server but open fine for visitors
        foreach ($urls as $url) {
            try {
                $status = Http::timeout(8)->withHeaders(['User-Agent' => 'TheUniqueIsland link check'])->head($url)->status();
                if ($status === 405 || $status === 403) {
                    $status = Http::timeout(8)->get($url)->status(); // some sites refuse a header-only request
                }
                if ($status >= 400 && $status !== 403 && $status !== 429) {
                    $broken[] = "{$status} {$url}";
                }
            } catch (\Throwable) {
                $unreached[] = $url;
            }
        }
        $live = Island::live()->with('media')->get();
        $name = fn (Island $i) => $i->getTranslation('title', 'en').' ('.$i->slug.')';
        // Missing photos or a map point needs doing. No asking price can be right: the seller may not state one.
        $thin = $live->filter(fn (Island $i) => $i->media->where('collection_name', 'photos')->isEmpty() || $i->lat === null)->map($name)->take(40);
        $unpriced = $live->filter(fn (Island $i) => ! $i->sale_price && ! $i->rent_price_night)->map($name)->take(40);

        [$speed, $slow] = $this->speed($live->first());

        $this->info(count($broken).' broken link(s), '.$thin->count().' incomplete listing(s).');
        $this->info($slow.' slow page(s).');
        if (($broken || $thin->isNotEmpty() || $slow) && $site->contact_email) {
            $list = fn (iterable $lines) => implode("\n", [...$lines]) ?: 'none';
            Mail::raw('Checked '.count($urls)." links in guides and pages.\n\nBroken links:\n".$list($broken)."\n\nSites that did not answer this server (open them to check):\n".$list($unreached)
                ."\n\nLive listings missing photos or a map point:\n".$list($thin->all())."\n\nListings showing \"Price on request\":\n".$list($unpriced->all())
                ."\n\nMain pages (load time on the server, size of the page itself; pages over ".self::SLOW_SECONDS.' s or '.self::HEAVY_KB." KB are marked SLOW):\n".$list($speed),
                fn ($m) => $m->to($site->contact_email)->subject('Weekly check: '.count($broken).' broken link(s), '.$thin->count().' incomplete listing(s), '.$slow.' slow page(s)'));
        }

        return self::SUCCESS;
    }

    /**
     * Times the site's own main pages. Only addresses built from our own routes are opened.
     *
     * @return array{0: array<int, string>, 1: int} report lines and how many pages were slow or heavy
     */
    private function speed(?Island $island): array
    {
        $pages = ['Home' => route('home'), 'Islands for sale' => route('islands.index', ['listing' => 'sale']), 'Countries' => route('countries.index')];
        if ($island) {
            $pages['An island page'] = route('islands.show', $island->slug);
        }
        $lines = [];
        $slow = 0;
        foreach ($pages as $label => $url) {
            try {
                $start = microtime(true);
                $response = Http::timeout(20)->withHeaders(['User-Agent' => 'TheUniqueIsland speed check'])->get($url);
                $seconds = microtime(true) - $start;
                $kb = strlen($response->body()) / 1024;
                $bad = $response->status() >= 400 || $seconds > self::SLOW_SECONDS || $kb > self::HEAVY_KB;
                $slow += $bad ? 1 : 0;
                $lines[] = ($bad ? 'SLOW ' : '').$label.': '.number_format($seconds, 2).' s, '.number_format($kb).' KB, status '.$response->status().' ('.$url.')';
            } catch (\Throwable) {
                $slow++;
                $lines[] = 'SLOW '.$label.': did not answer within 20 s ('.$url.')';
            }
        }

        return [$lines, $slow];
    }

    /** Web addresses from the site's own content only, https only, never an address inside a private network. */
    private function links(string $text): Collection
    {
        preg_match_all('~https://[^\s"\'<>)\\\\\]]+~', str_replace('\\/', '/', $text), $found);

        return collect($found[0])->map(fn ($u) => rtrim($u, '.,;'))->filter(fn ($u) => ! preg_match('/^https:\/\/(localhost|127\.|10\.|192\.168\.|169\.254\.|172\.(1[6-9]|2\d|3[01])\.)/', $u) && ! str_contains($u, 'theuniqueisland.com'));
    }
}
