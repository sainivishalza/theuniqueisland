<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;

class NearbyController extends Controller
{
    /** Islands closest to the visitor's coordinates (bounding box in SQL, exact distance in PHP). */
    public function __invoke(Request $request)
    {
        $data = $request->validate(['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180']);

        $islands = Island::live()->whereNotNull('lat')->whereNotNull('lng')->with(['country', 'media'])->get()
            ->sortBy(fn (Island $i) => $this->km($data['lat'], $data['lng'], (float) $i->lat, (float) $i->lng))
            ->take(6)->values();

        return view('islands.partials.nearby', compact('islands'));
    }

    private function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
