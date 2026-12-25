<?php

namespace App\Http\Controllers\Web;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Support\Currency;
use App\Models\CountryGuide;
use App\Support\IslandVocab;
use Illuminate\Support\Str;

/**
 * A page per country, and per region inside a country, made for people who search for islands there: how many islands, typical sizes and prices,
 * and the best of them. Built from live data, no hand-written claims. A region gets its own page once it has REGION_MIN live islands.
 */
class CountryController extends Controller
{
    public const REGION_MIN = 2;

    public function index()
    {
        $countries = Country::query()->whereHas('islands', fn ($q) => $q->where('status', 'live'))->withCount(['islands as live_count' => fn ($q) => $q->where('status', 'live')])->orderByDesc('live_count')->orderBy('name')->get();

        // The lowest asking price per country, compared after converting to the visitor's currency.
        $from = Island::live()->where('sale_price', '>', 0)->get(['country_code', 'sale_price', 'sale_currency'])
            ->groupBy('country_code')->map(fn ($group) => $group->min(fn (Island $i) => Currency::convert((float) $i->sale_price, $i->sale_currency ?: 'USD')));

        // The newest listing with a photo in each country gives the country its picture.
        $photos = Island::whereIn('id', Island::live()->whereHas('media', fn ($q) => $q->where('collection_name', 'photos'))->selectRaw('max(id)')->groupBy('country_code'))->with('media')->get()
            ->mapWithKeys(fn (Island $i) => [$i->country_code => ['card' => $i->getFirstMediaUrl('photos', 'card'), 'thumb' => $i->getFirstMediaUrl('photos', 'thumb'), 'tiny' => ($m = $i->getFirstMedia('photos')) && $m->hasGeneratedConversion('tiny') ? $m->getUrl('tiny') : null]])->all();

        $sort = in_array(request('sort'), ['name', 'price'], true) ? request('sort') : 'islands';
        $countries = match ($sort) {
            'name' => $countries->sortBy('name')->values(),
            'price' => $countries->sortBy(fn ($c) => $from[$c->code] ?? PHP_INT_MAX)->values(),
            default => $countries,
        };

        return view('countries.index', compact('countries', 'from', 'photos', 'sort'));
    }

    public function show(SearchIslands $search, string $code)
    {
        $country = Country::where('code', strtoupper($code))->firstOrFail();
        $live = Island::live()->where('country_code', $country->code);
        abort_unless((clone $live)->exists(), 404);

        $priced = (clone $live)->where('is_demo', false)->where('sale_price', '>', 0)->get(['sale_price', 'sale_currency', 'area_ha']);
        // In US dollars here; the page shows them in the visitor's currency.
        $usd = $priced->map(fn ($i) => Currency::convert((float) $i->sale_price, (string) $i->sale_currency, 'USD'));
        $perHa = $priced->filter(fn ($i) => $i->area_ha > 0)->map(fn ($i) => Currency::convert((float) $i->sale_price, (string) $i->sale_currency, 'USD') / (float) $i->area_ha)->sort()->values();

        $islands = $search(['country' => $country->code], 12);

        return view('countries.show', [
            'country' => $country,
            'islands' => $islands,
            'schema' => self::schema([['Countries', route('countries.index')], [$country->name, null]], $islands, __('Private islands in :country', ['country' => $country->name])),
            'stats' => [
                'count' => (clone $live)->count(),
                'sale' => (clone $live)->whereIn('listing_type', ['sale', 'both'])->count(),
                'rent' => (clone $live)->whereIn('listing_type', ['rent', 'both'])->count(),
                'min_price' => $usd->min(),
                'max_price' => $usd->max(),
                'median_per_ha' => $perHa->isEmpty() ? null : $perHa[intdiv($perHa->count(), 2)],
                'types' => (clone $live)->whereNotNull('island_type')->selectRaw('island_type, count(*) as total')->groupBy('island_type')->pluck('total', 'island_type'),
            ],
            'typeLabels' => IslandVocab::ISLAND_TYPES,
            // Only people who agreed to be listed: owners and brokers who said yes.
            'experts' => Host::where('status', 'approved')->where(fn ($q) => $q->where('is_broker', false)->orWhere('permission_status', 'agreed'))
                ->whereHas('islands', fn ($q) => $q->live()->where('country_code', $country->code))->withCount(['islands' => fn ($q) => $q->live()->where('country_code', $country->code)])->orderByDesc('islands_count')->limit(8)->get(),
            'rule' => $this->ownershipRule($country),
            'regions' => $this->regions($country),
            'guide' => CountryGuide::approvedFor($country->code),
        ]);
    }

    public function region(SearchIslands $search, string $code, string $region)
    {
        $country = Country::where('code', strtoupper($code))->firstOrFail();
        $regions = $this->regions($country);
        $name = $regions->firstWhere('slug', $region)['name'] ?? abort(404);
        $live = Island::live()->where('country_code', $country->code)->where('region', $name);
        $usd = (clone $live)->where('is_demo', false)->where('sale_price', '>', 0)->get(['sale_price', 'sale_currency'])
            ->map(fn ($i) => Currency::convert((float) $i->sale_price, (string) $i->sale_currency, 'USD'));

        $islands = $search(['country' => $country->code, 'region' => $name], 24);

        return view('countries.region', [
            'country' => $country, 'region' => $name, 'islands' => $islands,
            'schema' => self::schema([['Countries', route('countries.index')], [$country->name, route('countries.show', strtolower($country->code))], [$name, null]], $islands, __('Private islands in :region, :country', ['region' => $name, 'country' => $country->name])),
            'stats' => ['count' => (clone $live)->count(), 'sale' => (clone $live)->whereIn('listing_type', ['sale', 'both'])->count(), 'rent' => (clone $live)->whereIn('listing_type', ['rent', 'both'])->count(), 'min_price' => $usd->min()],
            'others' => $regions->where('slug', '!=', $region)->values(),
        ]);
    }

    /**
     * Structured data for search engines: where the page sits (breadcrumbs) and the islands it lists, each by its own address.
     *
     * @param  array<int, array{0: string, 1: ?string}>  $trail
     * @param  iterable<Island>  $islands
     * @return array<string, mixed>
     */
    private static function schema(array $trail, iterable $islands, string $name): array
    {
        $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')]];
        foreach ($trail as $n => [$label, $url]) {
            $crumbs[] = array_filter(['@type' => 'ListItem', 'position' => $n + 2, 'name' => $label, 'item' => $url]);
        }
        $items = [];
        foreach ($islands as $n => $island) {
            $items[] = ['@type' => 'ListItem', 'position' => $n + 1, 'url' => route('islands.show', $island->slug), 'name' => $island->getTranslation('title', app()->getLocale())];
        }

        return ['@context' => 'https://schema.org', '@graph' => [
            ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs],
            ['@type' => 'CollectionPage', 'name' => $name, 'url' => url()->current(), 'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items]],
        ]];
    }

    /**
     * The regions of a country with enough live islands for a page of their own, most islands first.
     *
     * @return \Illuminate\Support\Collection<int, array{name: string, slug: string, count: int}>
     */
    public static function regions(Country $country): \Illuminate\Support\Collection
    {
        return Island::live()->where('country_code', $country->code)->whereNotNull('region')->where('region', '!=', '')
            ->selectRaw('region, count(*) as total')->groupBy('region')->having('total', '>=', self::REGION_MIN)->orderByDesc('total')->orderBy('region')->get()
            ->map(fn ($r) => ['name' => trim((string) $r->region), 'slug' => Str::slug((string) $r->region), 'count' => (int) $r->total])
            ->filter(fn ($r) => $r['slug'] !== '')->unique('slug')->values();
    }

    /** The country's part of the foreign ownership guide, so the text is kept in one place (Admin, Pages). */
    private function ownershipRule(Country $country): ?string
    {
        $heading = $country->code === 'GB' ? 'Scotland' : $country->getRawOriginal('name'); // headings are written in English
        $guide = Page::where('slug', 'can-foreigners-buy-an-island')->where('is_published', true)->first();
        $blocks = array_values($guide?->blocks ?? []);
        // A translation has the same sections in the same order, so the position found in English is the position there.
        $shown = array_values($guide?->inLocale(app()->getLocale())->blocks ?? []);
        foreach ($blocks as $n => $block) {
            if ($block['type'] === 'heading' && ($block['data']['text'] ?? '') === $heading) {
                return $shown[$n + 1]['data']['text'] ?? $blocks[$n + 1]['data']['text'] ?? null;
            }
        }

        return null;
    }
}
