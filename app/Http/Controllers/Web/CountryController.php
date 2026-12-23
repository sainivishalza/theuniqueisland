<?php

namespace App\Http\Controllers\Web;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Support\Currency;
use App\Support\IslandVocab;

/** A page per country: how many islands, typical sizes and prices, and the best of them. Built from live data, no hand-written claims. */
class CountryController extends Controller
{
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

        return view('countries.show', [
            'country' => $country,
            'islands' => $search(['country' => $country->code], 12),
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
        ]);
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
