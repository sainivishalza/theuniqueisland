<?php

namespace App\Http\Controllers\Host;

use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IllegalStatusChange;
use App\Actions\Islands\IslandNotReady;
use App\Actions\Islands\IslandReadiness;
use App\Actions\Islands\SubmitForReview;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Island;
use App\Support\Currency;
use App\Support\IslandVocab;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class IslandWizardController extends Controller
{
    public const STEPS = [1 => 'Basics', 2 => 'Details', 3 => 'Media', 4 => 'Pricing', 5 => 'Description', 6 => 'Review'];

    public const MIN_PHOTOS = 5;

    public function create(Request $request)
    {
        $island = $request->user()->host->islands()->create([
            'title' => ['en' => 'Untitled island'], 'status' => 'draft', 'listing_type' => 'sale',
        ]);

        return redirect()->route('host.islands.wizard', [$island, 1]);
    }

    public function show(Request $request, Island $island, int $step)
    {
        $this->authorize('update', $island);
        abort_unless(isset(self::STEPS[$step]), 404);

        return view("host.wizard.step{$step}", [
            'island' => $island->load('media'), 'step' => $step, 'steps' => self::STEPS,
            'countries' => Country::orderBy('name')->get(),
            'problems' => $step === 6 ? $this->readiness($island) : [],
        ]);
    }

    public function save(Request $request, Island $island, int $step)
    {
        $this->authorize('update', $island);
        abort_unless(isset(self::STEPS[$step]), 404);
        abort_unless(in_array($island->status, ['draft', 'rejected', 'paused', 'live', 'pending'], true), 403);

        match ($step) {
            1 => $island->update($this->basics($request)),
            2 => $island->update($this->details($request)),
            3 => $this->media($request, $island),
            4 => $island->update($this->pricing($request, $island)),
            5 => $island->update($this->description($request)),
            6 => null,
        };

        $next = min($step + 1, 6);

        return $request->input('stay') ? back()->with('status', 'Saved.') : redirect()->route('host.islands.wizard', [$island, $next]);
    }

    public function submit(Request $request, Island $island, SubmitForReview $submitForReview)
    {
        $this->authorize('update', $island);

        $request->validate(['confirm_ownership' => 'accepted', 'confirm_no_deposit' => 'accepted']);

        try {
            $submitForReview($island);
        } catch (IslandNotReady $e) {
            return redirect()->route('host.islands.wizard', [$island, 6])->withErrors(['submit' => $e->problems]);
        } catch (IllegalStatusChange $e) {
            return redirect()->route('host.dashboard')->with('status', $e->getMessage());
        }

        return redirect()->route('host.dashboard')->with('status', 'Submitted for review. We will email you when it is approved.');
    }

    public function destroyMedia(Request $request, Island $island, Media $media)
    {
        $this->authorize('update', $island);
        abort_unless($media->model_type === Island::class && $media->model_id === $island->id, 404);

        $media->delete();

        return back();
    }

    /** Ownership documents are private: only the owning host streams them. */
    public function document(Request $request, Island $island, Media $media)
    {
        $this->authorize('view', $island);
        abort_unless($media->model_type === Island::class && $media->model_id === $island->id && $media->collection_name === 'documents', 404);

        return response()->download($media->getPath(), $media->file_name);
    }

    public function status(Request $request, Island $island, ChangeIslandStatus $changeStatus)
    {
        $this->authorize('update', $island);
        $action = $request->validate(['action' => 'required|in:pause,resume,sold'])['action'];

        try {
            $changeStatus->host($island, $action);
        } catch (IllegalStatusChange $e) {
            return back()->with('status', 'That change is not allowed: '.$e->getMessage());
        }

        return back()->with('status', 'Listing updated.');
    }

    /** @return array<int, string> */
    private function readiness(Island $island): array
    {
        return app(IslandReadiness::class)($island);
    }

    /** @return array<string, mixed> */
    private function basics(Request $request): array
    {
        $d = $request->validate([
            'listing_type' => ['required', IslandVocab::in('LISTING_TYPES')],
            'title' => 'required|string|max:160',
            'country_code' => 'required|exists:countries,code',
            'region' => 'nullable|string|max:120',
            'nearest_city' => 'nullable|string|max:120',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);
        $d['title'] = ['en' => $d['title']];

        return $d;
    }

    /** @return array<string, mixed> */
    private function details(Request $request): array
    {
        return $request->validate([
            'area_ha' => 'required|numeric|min:0.01|max:1000000',
            'island_type' => ['required', IslandVocab::in('ISLAND_TYPES')],
            'ownership_type' => ['required', IslandVocab::in('OWNERSHIP_TYPES')],
            'lease_years' => 'nullable|integer|min:1|max:999',
            'bedrooms' => 'nullable|integer|min:0|max:100',
            'bathrooms' => 'nullable|integer|min:0|max:100',
            'max_guests' => 'nullable|integer|min:1|max:500',
            'distance_to_city_km' => 'nullable|numeric|min:0',
            'amenities' => 'nullable|array',
            'amenities.*' => IslandVocab::in('AMENITIES'),
        ]) + ['amenities' => $request->input('amenities', [])];
    }

    private function media(Request $request, Island $island): void
    {
        $request->validate([
            'video_url' => 'nullable|url|max:255',
            'photos' => 'nullable|array|max:30',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240',
            'alt' => 'required_with:photos|nullable|string|max:160',
            'documents' => 'nullable|array|max:10',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $island->update(['video_url' => $request->input('video_url')]);

        foreach ($request->file('photos', []) as $photo) {
            $island->addMedia($photo)->withCustomProperties(['alt' => $request->input('alt')])->toMediaCollection('photos');
        }
        foreach ($request->file('documents', []) as $doc) {
            $island->addMedia($doc)->toMediaCollection('documents');
        }
    }

    /** @return array<string, mixed> */
    private function pricing(Request $request, Island $island): array
    {
        $needsSale = in_array($island->listing_type, ['sale', 'both'], true);
        $needsRent = in_array($island->listing_type, ['rent', 'both'], true);

        return $request->validate([
            'sale_price' => [$needsSale ? 'required' : 'nullable', 'numeric', 'min:1'],
            'sale_currency' => 'required|string|size:3|in:'.implode(',', Currency::SUPPORTED),
            'rent_price_night' => [$needsRent ? 'required' : 'nullable', 'numeric', 'min:1'],
            'rent_price_week' => 'nullable|numeric|min:1',
            'rent_currency' => 'required|string|size:3|in:'.implode(',', Currency::SUPPORTED),
            'min_nights' => 'nullable|integer|min:1|max:365',
        ]);
    }

    /** @return array<string, mixed> */
    private function description(Request $request): array
    {
        $d = $request->validate([
            'tagline' => 'nullable|string|max:200',
            'description' => 'required|string|min:100|max:8000',
            'rules' => 'nullable|string|max:2000',
            'cancellation_policy' => 'nullable|string|max:2000',
        ]);
        $d['tagline'] = ['en' => $d['tagline'] ?? ''];
        $d['description'] = ['en' => $d['description']];

        return $d;
    }
}
