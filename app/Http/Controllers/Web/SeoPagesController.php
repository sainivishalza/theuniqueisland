<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\PingIndexNow;
use App\Models\CountryGuide;
use App\Models\Island;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SeoPagesController extends Controller
{
    public function indexNowKey()
    {
        return response(PingIndexNow::key(), 200, ['Content-Type' => 'text/plain']);
    }

    /** Two countries' buying rules side by side, from guides a lawyer has checked. */
    public function compareRules(Request $request)
    {
        $guides = CountryGuide::approved()->with('country', 'checkedBy')->get()->keyBy('country_code');
        $pick = fn (string $key) => $guides->get(strtoupper((string) (is_string($request->query($key)) ? $request->query($key) : '')));

        return view('pages.compare-rules', ['guides' => $guides->sortBy(fn (CountryGuide $g) => $g->country?->name), 'a' => $pick('a'), 'b' => $pick('b')]);
    }

    /** What was listed and what sold in one month. */
    public function newAndSold(?string $month = null)
    {
        $from = $month ? Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay() : now()->startOfMonth();
        abort_if($from->isFuture() || $from->lt(now()->subYears(2)), 404);
        $to = $from->copy()->endOfMonth();
        $base = fn () => Island::query()->where('is_demo', false)->where('is_private', false)->forCards();

        return view('pages.new-and-sold', [
            'from' => $from,
            'new' => $base()->where('status', 'live')->whereBetween('published_at', [$from, $to])->latest('published_at')->limit(24)->get(),
            'sold' => $base()->where('status', 'sold')->whereBetween('updated_at', [$from, $to])->latest('updated_at')->limit(24)->get(),
        ]);
    }

    /** The "Listed on" picture a broker can put on their own website. */
    public function badge()
    {
        $name = e(config('app.name'));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="220" height="48" viewBox="0 0 220 48" role="img" aria-label="Listed on '.$name.'"><rect width="220" height="48" rx="8" fill="#0B1D2A"/><text x="110" y="20" fill="#F4EBDD" font-family="Arial,sans-serif" font-size="11" text-anchor="middle">LISTED ON</text><text x="110" y="37" fill="#fff" font-family="Georgia,serif" font-size="15" text-anchor="middle">'.$name.'</text></svg>';

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=86400']);
    }
}
