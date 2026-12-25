<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Provider;
use App\Settings\PanelSettings;
use App\Support\DealRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The partner firm's own area: its listing in our directory and the deals the owner put it on. */
class PartnerController extends Controller
{
    public function show(Request $request): View
    {
        $provider = $request->user()->provider;
        $deals = DealRoom::dealsFor($request->user())->with('island')->withCount('messages')->latest('updated_at')->paginate(20);

        return view('partner.dashboard', [
            'provider' => $provider, 'deals' => $deals, 'canEdit' => app(PanelSettings::class)->partner_profile_edit,
            'countries' => Country::orderBy('name')->pluck('name', 'code'),
        ]);
    }

    /** The firm keeps its own services, countries and languages up to date. Publishing in the directory stays with our team. */
    public function update(Request $request): RedirectResponse
    {
        abort_unless(app(PanelSettings::class)->partner_profile_edit, 404);
        $data = $request->validate([
            'services' => 'nullable|array', 'services.*' => [Rule::in(array_keys(Provider::SERVICES))],
            'countries_served' => 'nullable|array|max:40', 'countries_served.*' => 'exists:countries,code',
            'languages' => 'nullable|string|max:120',
        ]);
        $request->user()->provider->update(['services' => array_values($data['services'] ?? []) ?: null, 'countries_served' => array_values($data['countries_served'] ?? []) ?: null, 'languages' => $data['languages'] ?? null]);

        return back()->with('status', __('Saved. Buyers see the new details once your firm is in the directory.'));
    }
}
