<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CountryGuide;
use App\Models\Island;
use App\Support\IslandVocab;
use Illuminate\Http\Request;

/** The buyer's trust pages: what has been checked on one listing, and the checklist to work through before paying anyone. */
class PassportController extends Controller
{
    public function show(string $slug)
    {
        $island = Island::live()->where('slug', $slug)->with(['host', 'country'])->firstOrFail();
        $checks = (array) $island->verification;
        $level = $island->is_verified ? 'Verified listing' : ($checks ? 'Partly checked' : 'Not yet verified');

        return view('islands.passport', ['island' => $island, 'checks' => $checks, 'level' => $level, 'title_note' => IslandVocab::OWNERSHIP_NOTES[$island->ownership_type] ?? null]);
    }

    public function checklist(Request $request)
    {
        $island = is_string($request->query('island')) ? Island::live()->where('slug', $request->query('island'))->first() : null;

        return view('pages.due-diligence', ['island' => $island, 'guide' => CountryGuide::approvedFor($island?->country_code),
            'guides' => CountryGuide::approved()->with('country')->get()->sortBy(fn (CountryGuide $g) => $g->country?->name)]);
    }
}
