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
        $filters = $request->validate(SearchIslands::rules() + ['partial' => 'nullable|boolean']);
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

        $similar = Island::live()->withRating()->where('id', '!=', $island->id)
            ->where('country_code', $island->country_code)->with(['country', 'media'])->take(3)->get();

        return view('islands.show', compact('island', 'similar'));
    }
}
