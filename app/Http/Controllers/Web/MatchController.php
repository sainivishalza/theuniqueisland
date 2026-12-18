<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\IslandMatch;
use App\Support\IslandVocab;
use Illuminate\Http\Request;

/** "Find my island": a short form, answered in the address so a result can be shared. Nothing is stored. */
class MatchController extends Controller
{
    public function __invoke(Request $request, IslandMatch $match)
    {
        $wishes = $request->validate([
            'listing' => 'nullable|in:sale,rent', 'budget' => 'nullable|numeric|min:0', 'min_area' => 'nullable|numeric|min:0',
            'island_type' => ['nullable', IslandVocab::in('ISLAND_TYPES')], 'airport_km' => 'nullable|numeric|min:0', 'freehold' => 'nullable|boolean',
            'amenities' => 'nullable|array', 'amenities.*' => ['string', IslandVocab::in('AMENITIES')],
        ]);

        return view('pages.matchmaker', ['wishes' => $wishes, 'results' => $wishes ? $match->rank($wishes) : null]);
    }
}
