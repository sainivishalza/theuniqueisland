<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Island;
use App\Models\IslandPriceChange;
use App\Models\Page;
use App\Models\Provider;
use App\Support\Climate;

/** Read-only pages built only from what people have really entered. Each stays hidden or says "not yet" when there is nothing true to show. */
class InfoController extends Controller
{
    /** Fewest real listings in a country before a median is shown. */
    public const MARKET_MINIMUM = 5;

    public function directory()
    {
        $providers = Provider::published()->orderBy('kind')->orderBy('country_code')->orderBy('name')->get();
        abort_if($providers->isEmpty(), 404);

        return view('pages.directory', ['groups' => $providers->groupBy('kind'), 'countries' => Country::pluck('name', 'code')]);
    }

    /** A lawyer we invited to the directory says no: they are never written to again. Reached only through the signed link in our email. */
    public function declineInvite(Provider $provider)
    {
        $provider->update(['invite_status' => 'declined']);

        return view('newsletter.status', ['title' => 'Thank you', 'message' => 'We will not write to you again about our directory.']);
    }

    public function access(string $slug)
    {
        $island = Island::live()->where('slug', $slug)->with('country')->firstOrFail();

        return view('islands.access', ['island' => $island, 'weather' => $island->lat && $island->lng ? app(Climate::class)->monthly((float) $island->lat, (float) $island->lng) : []]);
    }

    public function brochure(string $slug)
    {
        return view('islands.brochure', ['island' => Island::live()->where('slug', $slug)->with(['country', 'media'])->firstOrFail()]);
    }

    public function sold()
    {
        $islands = Island::where('status', 'sold')->where('is_demo', false)->where('is_private', false)->with('country')->latest('updated_at')->get();
        abort_if($islands->isEmpty(), 404);

        return view('pages.sold', ['islands' => $islands]);
    }

    public function yield()
    {
        return view('pages.yield');
    }

    public function stories()
    {
        return view('pages.stories', ['stories' => Page::where('kind', 'story')->where('is_published', true)->latest()->get(), 'story' => null]);
    }

    public function story(string $slug)
    {
        return view('pages.stories', ['stories' => collect(), 'story' => Page::where('kind', 'story')->where('is_published', true)->where('slug', $slug)->firstOrFail()]);
    }

    /** Changes a host made to an asking price in the last six months. Demo listings are left out. */
    public function priceChanges()
    {
        $changes = IslandPriceChange::where('created_at', '>=', now()->subMonths(6))
            ->whereHas('island', fn ($q) => $q->live()->where('is_demo', false))
            ->with('island.country')->latest('created_at')->limit(100)->get();

        return view('pages.price-changes', ['changes' => $changes]);
    }

    public function market()
    {
        $rows = Island::live()->where('is_demo', false)->whereNotNull('sale_price')->where('area_ha', '>', 0)->with('country')->get()
            ->groupBy(fn (Island $i) => $i->country_code.'|'.$i->sale_currency)
            ->filter(fn ($group) => $group->count() >= self::MARKET_MINIMUM)
            ->map(function ($group) {
                $perHa = $group->map(fn (Island $i) => $i->pricePerHectare())->sort()->values();

                return ['country' => $group->first()->country?->name, 'currency' => $group->first()->sale_currency, 'count' => $group->count(), 'median' => $perHa[intdiv($perHa->count(), 2)]];
            })->sortBy('country')->values();

        return view('pages.market', ['rows' => $rows]);
    }
}
