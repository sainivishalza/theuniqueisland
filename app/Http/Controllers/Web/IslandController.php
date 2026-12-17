<?php

namespace App\Http\Controllers\Web;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Island;
use App\Support\Currency;
use App\Support\IslandVocab;
use Illuminate\Http\Request;

class IslandController extends Controller
{
    /** Budgets (in dollars) that get their own "islands under X" page. */
    public const BUDGETS = ['100000', '250000', '500000', '1000000'];

    public function index(Request $request, SearchIslands $search, ?string $listing = null)
    {
        return $this->render($request, $search, $listing);
    }

    /** /islands/type/lake: the same search with one island type preset, with its own title for search engines. */
    public function byType(Request $request, SearchIslands $search, string $type)
    {
        $label = IslandVocab::ISLAND_TYPES[$type];

        return $this->render($request, $search, null, ['island_type' => $type], "{$label} private islands", "Browse {$label} private islands for sale and rent, with ownership details and verified hosts.");
    }

    /** /buy/under/500000: islands for sale up to a budget. */
    public function underBudget(Request $request, SearchIslands $search, string $amount)
    {
        $price = Currency::format((float) $amount, 'USD');

        return $this->render($request, $search, 'sale', ['max_price' => (int) $amount], "Private islands for sale under {$price}", "Private islands for sale up to {$price}: prices, size, ownership type and location.");
    }

    /** @param array<string, mixed> $preset */
    private function render(Request $request, SearchIslands $search, ?string $listing, array $preset = [], ?string $heading = null, ?string $intro = null)
    {
        $filters = $request->validate(SearchIslands::rules() + ['partial' => 'nullable|boolean']);
        $filters = array_merge($filters, $preset);
        $filters['listing'] = $listing;
        unset($filters['partial']);

        $islands = $search($filters);

        // htmx infinite scroll requests only need the next batch of cards.
        if ($request->boolean('partial')) {
            return view('islands.partials.cards', compact('islands'));
        }

        return view('islands.index', [
            'islands' => $islands,
            'listing' => $listing,
            'landingHeading' => $heading,
            'landingIntro' => $intro,
            'filters' => $filters,
            'countries' => Country::orderBy('name')->get(),
            'markers' => $search->query($filters)->whereNotNull('lat')->whereNotNull('lng')->setEagerLoads([])->reorder()->limit(500)->get(['slug', 'title', 'lat', 'lng'])
                ->map(fn ($i) => ['slug' => $i->slug, 'title' => $i->getTranslation('title', 'en'), 'lat' => (float) $i->lat, 'lng' => (float) $i->lng])->values(),
        ]);
    }

    public function show(string $slug)
    {
        $island = Island::live()->where('slug', $slug)
            ->with(['host.user', 'country', 'media', 'availability', 'priceChanges', 'reviews' => fn ($q) => $q->where('status', 'approved')->with('user')])
            ->firstOrFail();

        $similar = Island::live()->forCards()->where('id', '!=', $island->id)
            ->where('country_code', $island->country_code)->with(['country', 'media'])->take(3)->get();

        return view('islands.show', compact('island', 'similar'));
    }
}
