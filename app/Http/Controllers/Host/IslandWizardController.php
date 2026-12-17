<?php

namespace App\Http\Controllers\Host;

use App\Filament\Resources\Islands\Schemas\IslandForm;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Island;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

    public function submit(Request $request, Island $island)
    {
        $this->authorize('update', $island);

        $request->validate(['confirm_ownership' => 'accepted', 'confirm_no_deposit' => 'accepted']);

        $problems = $this->readiness($island->load('media'));
        if ($problems) {
            return redirect()->route('host.islands.wizard', [$island, 6])->withErrors(['submit' => $problems]);
        }

        if (Str::startsWith($island->slug, 'untitled-island-')) {
            $island->slug = Str::slug($island->getTranslation('title', 'en')).'-'.Str::lower(Str::random(5));
        }
        $island->status = 'pending';
        $island->save();

        return redirect()->route('host.dashboard')->with('status', 'Submitted for review. We will email you when it is approved.');
    }

    public function destroyMedia(Request $request, Island $island, Media $media)
    {
        $this->authorize('update', $island);
        abort_unless($media->model_type === Island::class && $media->model_id === $island->id, 404);

        $media->delete();

        return back();
    }

    public function status(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $action = $request->validate(['action' => 'required|in:pause,resume,sold'])['action'];

        match ($action) {
            'pause' => $island->status === 'live' && $island->update(['status' => 'paused']),
            'resume' => $island->status === 'paused' && $island->update(['status' => 'live']),
            'sold' => in_array($island->status, ['live', 'paused'], true) && $island->update(['status' => 'sold']),
        };

        return back()->with('status', 'Listing updated.');
    }

    /** @return array<int, string> */
    private function readiness(Island $island): array
    {
        $p = [];
        $title = $island->getTranslation('title', 'en');
        if ($title === '' || $title === 'Untitled island') {
            $p[] = 'Add a title (step 1).';
        }
        foreach (['country_code' => 'a country', 'lat' => 'a map pin', 'area_ha' => 'the area', 'ownership_type' => 'the ownership type', 'island_type' => 'the island type'] as $f => $label) {
            if ($island->{$f} === null || $island->{$f} === '') {
                $p[] = "Add {$label}.";
            }
        }
        if (strlen((string) $island->getTranslation('description', 'en')) < 100) {
            $p[] = 'Write a description of at least 100 characters (step 5).';
        }
        if ($island->getMedia('photos')->count() < self::MIN_PHOTOS) {
            $p[] = 'Upload at least '.self::MIN_PHOTOS.' photos (step 3).';
        }
        if (in_array($island->listing_type, ['sale', 'both'], true) && ! $island->sale_price) {
            $p[] = 'Set a sale price (step 4).';
        }
        if (in_array($island->listing_type, ['rent', 'both'], true) && ! $island->rent_price_night) {
            $p[] = 'Set a nightly rent price (step 4).';
        }

        return $p;
    }

    /** @return array<string, mixed> */
    private function basics(Request $request): array
    {
        $d = $request->validate([
            'listing_type' => ['required', Rule::in(['sale', 'rent', 'both'])],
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
            'island_type' => ['required', Rule::in(['ocean', 'lake', 'river', 'atoll', 'coastal'])],
            'ownership_type' => ['required', Rule::in(['freehold', 'torrens_title', 'tax_declaration', 'leasehold', 'corporation', 'other'])],
            'lease_years' => 'nullable|integer|min:1|max:999',
            'bedrooms' => 'nullable|integer|min:0|max:100',
            'bathrooms' => 'nullable|integer|min:0|max:100',
            'max_guests' => 'nullable|integer|min:1|max:500',
            'distance_to_city_km' => 'nullable|numeric|min:0',
            'amenities' => 'nullable|array',
            'amenities.*' => Rule::in(array_keys(IslandForm::AMENITIES)),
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
