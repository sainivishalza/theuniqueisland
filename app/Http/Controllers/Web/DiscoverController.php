<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CountryGuide;
use App\Models\Island;
use App\Models\IslandPackage;
use App\Settings\PanelSettings;
use App\Support\Currency;
use App\Support\MarketReport;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/** Public pages for search engines and visitors: the market report, the new-listings feeds, island packages, events, residency, how to list, and "A vs B" comparisons. */
class DiscoverController extends Controller
{
    public function report()
    {
        return view('discover.report', ['report' => MarketReport::build()]);
    }

    public function reportPdf()
    {
        $report = MarketReport::build();

        return response(MarketReport::pdf($report), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="island-market-'.$report['month']->format('Y-m').'.pdf"']);
    }

    /** RSS 2.0 of the 50 newest live islands, for partner sites and feed readers. */
    public function rss()
    {
        return response()->view('discover.rss', ['islands' => $this->newest()], 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    /** The same list as JSON Feed 1.1. */
    public function json()
    {
        $items = $this->newest()->map(fn (Island $i) => array_filter([
            'id' => route('islands.show', $i->slug),
            'url' => route('islands.show', $i->slug),
            'title' => $i->getTranslation('title', 'en'),
            'summary' => Str::limit(strip_tags((string) $i->getTranslation('description', 'en', false)), 300),
            'image' => $i->getFirstMediaUrl('photos', 'card') ?: null,
            'date_published' => ($i->published_at ?? $i->created_at)?->toRfc3339String(),
            'tags' => array_values(array_filter([$i->country?->name, $i->listing_type])),
            '_price' => $i->sale_price ? ['amount' => (float) $i->sale_price, 'currency' => $i->sale_currency] : null,
        ]))->values();

        return response()->json(['version' => 'https://jsonfeed.org/version/1.1', 'title' => 'The Unique Island: new private islands', 'home_page_url' => route('home'), 'feed_url' => route('feed.json'), 'items' => $items]);
    }

    public function packages()
    {
        return view('discover.packages', ['packages' => IslandPackage::where('is_published', true)->latest()->get()]);
    }

    public function package(string $slug)
    {
        $package = IslandPackage::where('is_published', true)->where('slug', $slug)->firstOrFail();
        $islands = $package->islands();
        $total = $islands->sum(fn (Island $i) => $i->sale_price ? Currency::convert((float) $i->sale_price, $i->sale_currency ?: 'USD', 'USD') : 0);

        return view('discover.package', ['package' => $package, 'islands' => $islands, 'total' => $total]);
    }

    public function events()
    {
        $islands = Island::live()->whereIn('listing_type', ['rent', 'both'])->where('max_guests', '>=', 12)->forCards()->with(['country', 'media'])->orderByDesc('max_guests')->limit(12)->get();

        return view('discover.events', ['islands' => $islands]);
    }

    public function residency()
    {
        return view('discover.residency', ['guides' => CountryGuide::approved()->with('country')->get()->sortBy(fn (CountryGuide $g) => $g->country?->name)]);
    }

    public function howToList(PanelSettings $panels)
    {
        return view('discover.how-to-list', ['video' => $panels->how_to_list_video]);
    }

    /** /compare/coral-key-vs-reef-cay: two islands side by side, with a title search engines understand. */
    public function versus(string $pair)
    {
        [$a, $b] = array_pad(explode('-vs-', $pair, 2), 2, null);
        abort_unless($a && $b && $a !== $b, 404);
        $islands = Island::live()->whereIn('slug', [$a, $b])->withTourFlags()->with(['country', 'media'])->get()->sortBy(fn (Island $i) => $i->slug === $a ? 0 : 1)->values();
        abort_unless($islands->count() === 2, 404);

        return view('compare', ['islands' => $islands, 'shareSlugs' => [$a, $b], 'versus' => $islands->map(fn (Island $i) => $i->getTranslation('title', app()->getLocale()))->implode(' vs ')]);
    }

    /** @return Collection<int, Island> */
    private function newest()
    {
        return Island::live()->where('is_demo', false)->with(['country', 'media'])->orderByDesc('published_at')->orderByDesc('id')->limit(50)->get();
    }
}
