<?php

namespace App\Http\Controllers\Api\V1\Host;

use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IslandNotReady;
use App\Actions\Islands\SubmitForReview;
use App\Actions\Islands\UpdateIslandDetails;
use App\Actions\Plans\PlanLimits;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\IslandResource;
use App\Models\Island;
use App\Support\Currency;
use App\Support\IslandVocab;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IslandController extends Controller
{
    /** The signed-in host's islands, any status. */
    public function index(Request $request)
    {
        return IslandResource::collection($request->user()->host->islands()->with(['country', 'host', 'media'])->latest()->paginate(20));
    }

    /** Create a draft island. Only title, listing_type and country_code are required here; the rest can follow with PUT. */
    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertCanAdd($request->user()->host);
        $data = $this->validated($request, creating: true);
        $island = $request->user()->host->islands()->create($this->toAttributes($data) + ['status' => 'draft']);

        return (new IslandResource($island->load(['country', 'host', 'media'])))->response()->setStatusCode(201);
    }

    public function show(Request $request, Island $island)
    {
        $this->authorize('view', $island);

        return new IslandResource($island->load(['country', 'host', 'media']));
    }

    /** Update fields. Live or pending listings stay in their status; send them back through review by editing a draft. */
    /** Update fields. Changing ownership details (ownership type, lease, location, area, sale/rent) of a live listing sends it back to review. */
    public function update(Request $request, Island $island, UpdateIslandDetails $updateDetails)
    {
        $this->authorize('update', $island);
        $updateDetails($island, $this->toAttributes($this->validated($request, creating: false)));

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    public function destroy(Island $island)
    {
        $this->authorize('delete', $island);
        $island->delete();

        return response()->noContent();
    }

    /** Submit a draft for admin review. Fails with 422 and a list of what is missing. */
    public function submit(Request $request, Island $island, SubmitForReview $submitForReview)
    {
        $this->authorize('update', $island);
        $request->validate(['confirm_ownership' => 'accepted', 'confirm_no_deposit' => 'accepted']);

        try {
            $submitForReview($island);
        } catch (IslandNotReady $e) {
            return response()->json(['error' => ['code' => 'not_ready', 'message' => $e->getMessage(), 'details' => ['missing' => $e->problems]]], 422);
        }

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    /** Pause, resume or mark sold. */
    public function status(Request $request, Island $island, ChangeIslandStatus $changeStatus)
    {
        $this->authorize('update', $island);
        $action = $request->validate(['action' => 'required|in:pause,resume,sold,renew'])['action'];

        $changeStatus->host($island, $action); // a refused change becomes a 409 (see bootstrap/app.php)

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'title' => [$req, 'string', 'max:160'], 'listing_type' => [$req, IslandVocab::in('LISTING_TYPES')],
            'country_code' => [$req, 'exists:countries,code'], 'region' => 'nullable|string|max:120', 'nearest_city' => 'nullable|string|max:120',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180', 'distance_to_city_km' => 'nullable|numeric|min:0',
            'area_ha' => 'nullable|numeric|min:0.01|max:1000000', 'island_type' => ['nullable', IslandVocab::in('ISLAND_TYPES')],
            'ownership_type' => ['nullable', IslandVocab::in('OWNERSHIP_TYPES')],
            'lease_years' => 'nullable|integer|min:1|max:999', 'bedrooms' => 'nullable|integer|min:0|max:100', 'bathrooms' => 'nullable|integer|min:0|max:100',
            'max_guests' => 'nullable|integer|min:1|max:500', 'amenities' => 'nullable|array', 'amenities.*' => IslandVocab::in('AMENITIES'),
            'sale_price' => 'nullable|numeric|min:1', 'sale_currency' => ['sometimes', Rule::in(Currency::SUPPORTED)],
            'rent_price_night' => 'nullable|numeric|min:1', 'rent_price_week' => 'nullable|numeric|min:1', 'rent_currency' => ['sometimes', Rule::in(Currency::SUPPORTED)],
            'min_nights' => 'nullable|integer|min:1|max:365', 'nearest_airport' => 'nullable|string|max:120', 'airport_distance_km' => 'nullable|numeric|min:0|max:20000', 'boat_access' => 'nullable|string|max:160', 'climate' => 'nullable|string|max:160', 'documents_expire_on' => 'nullable|date|after:today', 'video_url' => 'nullable|url|max:255', 'tagline' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:8000', 'rules' => 'nullable|string|max:2000', 'cancellation_policy' => 'nullable|string|max:2000',
        ]);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function toAttributes(array $data): array
    {
        foreach (['title', 'tagline', 'description'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = ['en' => $data[$field] ?? ''];
            }
        }

        return $data;
    }
}
