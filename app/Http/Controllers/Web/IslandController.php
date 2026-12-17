<?php

namespace App\Http\Controllers\Web;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Island;
use Illuminate\Http\Request;

class IslandController extends Controller
{
    public function index(Request $request, SearchIslands $search, ?string $listing = null)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:80', 'country' => 'nullable|string|size:2',
            'min_price' => 'nullable|numeric|min:0', 'max_price' => 'nullable|numeric|min:0',
            'min_ha' => 'nullable|numeric|min:0', 'max_ha' => 'nullable|numeric|min:0',
            'island_type' => 'nullable|in:ocean,lake,river,atoll,coastal',
            'ownership_type' => 'nullable|in:freehold,torrens_title,tax_declaration,leasehold,corporation,other',
            'amenities' => 'nullable|array', 'amenities.*' => 'string|max:20',
            'guests' => 'nullable|integer|min:1', 'check_in' => 'nullable|date', 'check_out' => 'nullable|date|after:check_in',
            'sort' => 'nullable|in:'.implode(',', SearchIslands::SORTS),
        ]);
        $filters['listing'] = $listing;

        $islands = $search($filters);

        // htmx infinite scroll requests only need the next batch of cards.
        if ($request->header('HX-Request') && $request->header('HX-Target') === 'results-more') {
            return view('islands.partials.cards', compact('islands'));
        }

        return view('islands.index', [
            'islands' => $islands,
            'listing' => $listing,
            'filters' => $filters,
            'countries' => Country::orderBy('name')->get(),
            'markers' => $search->query($filters)->whereNotNull('lat')->whereNotNull('lng')->setEagerLoads([])->reorder()->limit(500)->get(['slug', 'title', 'lat', 'lng'])
                ->map(fn ($i) => ['slug' => $i->slug, 'title' => $i->getTranslation('title', 'en'), 'lat' => (float) $i->lat, 'lng' => (float) $i->lng])->values(),
        ]);
    }

    public function show(string $slug)
    {
        $island = Island::live()->where('slug', $slug)
            ->with(['host.user', 'country', 'media', 'availability', 'reviews' => fn ($q) => $q->where('status', 'approved')->with('user')])
            ->firstOrFail();

        $island->increment('views');

        $similar = Island::live()->where('id', '!=', $island->id)
            ->where('country_code', $island->country_code)->with(['country', 'media'])->take(3)->get();

        return view('islands.show', compact('island', 'similar'));
    }
}
