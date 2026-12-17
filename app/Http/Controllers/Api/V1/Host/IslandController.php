<?php

namespace App\Http\Controllers\Api\V1\Host;

use App\Actions\Islands\IslandReadiness;
use App\Filament\Resources\Islands\Schemas\IslandForm;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\IslandResource;
use App\Models\Island;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IslandController extends Controller
{
    /** The signed-in host's islands, any status. */
    public function index(Request $request)
    {
        return IslandResource::collection($request->user()->host->islands()->with(['country', 'host', 'media'])->latest()->paginate(20));
    }

    /** Create a draft island. Only title, listing_type and country_code are required here; the rest can follow with PUT. */
    public function store(Request $request)
    {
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
    public function update(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $island->update($this->toAttributes($this->validated($request, creating: false)));

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    public function destroy(Island $island)
    {
        $this->authorize('delete', $island);
        $island->delete();

        return response()->noContent();
    }

    /** Submit a draft for admin review. Fails with 422 and a list of what is missing. */
    public function submit(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $request->validate(['confirm_ownership' => 'accepted', 'confirm_no_deposit' => 'accepted']);
        abort_unless(in_array($island->status, ['draft', 'rejected'], true), 409, 'Only drafts and rejected listings can be submitted.');

        if ($problems = app(IslandReadiness::class)($island->load('media'))) {
            return response()->json(['error' => ['code' => 'not_ready', 'message' => 'The listing is not ready to submit.', 'details' => ['missing' => $problems]]], 422);
        }

        if (Str::startsWith($island->slug, 'untitled-island-')) {
            $island->slug = Str::slug($island->getTranslation('title', 'en')).'-'.Str::lower(Str::random(5));
        }
        $island->update(['status' => 'pending']);

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    /** Pause, resume or mark sold. */
    public function status(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $action = $request->validate(['action' => 'required|in:pause,resume,sold'])['action'];

        $allowed = ['pause' => ['live', 'paused'], 'resume' => ['paused', 'live'], 'sold' => [null, 'sold']];
        $from = ['pause' => 'live', 'resume' => 'paused'][$action] ?? null;
        abort_unless($action === 'sold' ? in_array($island->status, ['live', 'paused'], true) : $island->status === $from, 409, 'That status change is not allowed from the current status.');

        $island->update(['status' => $allowed[$action][1]]);

        return new IslandResource($island->fresh(['country', 'host', 'media']));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'title' => [$req, 'string', 'max:160'], 'listing_type' => [$req, Rule::in(['sale', 'rent', 'both'])],
            'country_code' => [$req, 'exists:countries,code'], 'region' => 'nullable|string|max:120', 'nearest_city' => 'nullable|string|max:120',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180', 'distance_to_city_km' => 'nullable|numeric|min:0',
            'area_ha' => 'nullable|numeric|min:0.01|max:1000000', 'island_type' => ['nullable', Rule::in(['ocean', 'lake', 'river', 'atoll', 'coastal'])],
            'ownership_type' => ['nullable', Rule::in(['freehold', 'torrens_title', 'tax_declaration', 'leasehold', 'corporation', 'other'])],
            'lease_years' => 'nullable|integer|min:1|max:999', 'bedrooms' => 'nullable|integer|min:0|max:100', 'bathrooms' => 'nullable|integer|min:0|max:100',
            'max_guests' => 'nullable|integer|min:1|max:500', 'amenities' => 'nullable|array', 'amenities.*' => Rule::in(array_keys(IslandForm::AMENITIES)),
            'sale_price' => 'nullable|numeric|min:1', 'sale_currency' => ['sometimes', Rule::in(Currency::SUPPORTED)],
            'rent_price_night' => 'nullable|numeric|min:1', 'rent_price_week' => 'nullable|numeric|min:1', 'rent_currency' => ['sometimes', Rule::in(Currency::SUPPORTED)],
            'min_nights' => 'nullable|integer|min:1|max:365', 'video_url' => 'nullable|url|max:255', 'tagline' => 'nullable|string|max:200',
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
