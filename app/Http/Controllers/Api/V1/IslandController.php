<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Islands\SearchIslands;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\IslandResource;
use App\Models\Island;
use Illuminate\Http\Request;

class IslandController extends Controller
{
    /**
     * Search islands.
     *
     * Same filtering as the website. Prices filter on the sale price when listing=sale and on the nightly price when listing=rent.
     * `near_lat`, `near_lng` and `radius_km` filter by a bounding box around a point.
     */
    public function index(Request $request, SearchIslands $search)
    {
        $filters = $request->validate([
            'listing' => 'nullable|in:sale,rent', 'q' => 'nullable|string|max:80', 'country' => 'nullable|string|size:2',
            'min_price' => 'nullable|numeric|min:0', 'max_price' => 'nullable|numeric|min:0', 'min_ha' => 'nullable|numeric|min:0', 'max_ha' => 'nullable|numeric|min:0',
            'island_type' => 'nullable|in:ocean,lake,river,atoll,coastal',
            'ownership_type' => 'nullable|in:freehold,torrens_title,tax_declaration,leasehold,corporation,other',
            'amenities' => 'nullable|array', 'amenities.*' => 'string|max:20', 'guests' => 'nullable|integer|min:1',
            'check_in' => 'nullable|date', 'check_out' => 'nullable|date|after:check_in',
            'available_from' => 'nullable|date', 'available_to' => 'nullable|date|after:available_from',
            'near_lat' => 'nullable|numeric|between:-90,90|required_with:near_lng,radius_km', 'near_lng' => 'nullable|numeric|between:-180,180|required_with:near_lat,radius_km',
            'radius_km' => 'nullable|numeric|min:1|max:5000|required_with:near_lat,near_lng',
            'sort' => 'nullable|in:'.implode(',', SearchIslands::SORTS), 'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $filters['check_in'] ??= $filters['available_from'] ?? null;
        $filters['check_out'] ??= $filters['available_to'] ?? null;

        return IslandResource::collection($search($filters, (int) ($filters['per_page'] ?? 12)));
    }

    /** One live island by slug. */
    public function show(string $slug)
    {
        $island = Island::live()->where('slug', $slug)->with(['country', 'host', 'media'])->firstOrFail();

        return new IslandResource($island);
    }

    /** Up to six live islands in the same country. */
    public function similar(string $slug)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();

        return IslandResource::collection(
            Island::live()->where('id', '!=', $island->id)->where('country_code', $island->country_code)->with(['country', 'host', 'media'])->take(6)->get()
        );
    }

    /** Blocked or booked date ranges for an island. */
    public function availability(string $slug)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => $island->availability()->where('date_to', '>=', now()->toDateString())->orderBy('date_from')->get()
            ->map(fn ($a) => ['from' => $a->date_from->toDateString(), 'to' => $a->date_to->toDateString(), 'status' => $a->status])]);
    }
}
