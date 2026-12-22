<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Staff place the map pin of listings that have none, one island at a time. */
class PinController extends Controller
{
    public function show(Request $request): View
    {
        $this->staffOnly($request);
        $after = (int) $request->query('after', 0);
        $missing = Island::live()->whereNull('lat')->orderBy('id');
        $island = (clone $missing)->where('id', '>', $after)->with('country')->first() ?? (clone $missing)->with('country')->first();
        $near = $island ? Island::live()->where('country_code', $island->country_code)->whereNotNull('lat')->selectRaw('avg(lat) as lat, avg(lng) as lng')->first() : null;

        return view('staff.pins', ['island' => $island, 'left' => (clone $missing)->count(), 'near' => $near?->lat !== null ? [(float) $near->lat, (float) $near->lng] : null]);
    }

    public function store(Request $request, Island $island): RedirectResponse
    {
        $this->staffOnly($request);
        $data = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);
        $island->update($data + ['proposed_lat' => null, 'proposed_lng' => null]);

        return redirect()->route('staff.pins', ['after' => $island->id])->with('status', 'Saved: '.$island->getTranslation('title', 'en'));
    }

    private function staffOnly(Request $request): void
    {
        abort_unless($request->user()?->hasAnyRole(['super_admin', 'admin']), 403);
    }
}
