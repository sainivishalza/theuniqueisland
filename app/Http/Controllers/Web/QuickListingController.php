<?php

namespace App\Http\Controllers\Web;

use App\Actions\Islands\QuickListing;
use App\Actions\Outreach\DraftFromLink;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\OutreachLead;
use App\Settings\OutreachSettings;
use App\Support\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/** "List your island in two minutes": the page a broker opens from the link in our invitation. Each island waits for staff review. */
class QuickListingController extends Controller
{
    public function show(Request $request, OutreachLead $lead): View
    {
        abort_unless($lead->kind === 'broker' && app(OutreachSettings::class)->quick_listing_enabled, 404);
        // The invitation is plain text, so opening it cannot be seen; opening its link can.
        $lead->opened_at ?? $lead->forceFill(['opened_at' => now()])->saveQuietly();

        return view('quick-listing.form', [
            'lead' => $lead, 'action' => $request->fullUrl(), 'countries' => Country::orderBy('name')->pluck('name', 'code'),
            'listed' => $lead->host?->islands()->count() ?? 0,
        ]);
    }

    public function store(Request $request, QuickListing $list, OutreachLead $lead): RedirectResponse
    {
        abort_unless($lead->kind === 'broker' && app(OutreachSettings::class)->quick_listing_enabled, 404);
        // "Fill the form from my page": read the broker's own page and come back with the fields filled in, nothing saved.
        if ($request->filled('draft_link')) {
            $request->validate(['draft_link' => 'required|url|max:500']);
            try {
                $draft = app(DraftFromLink::class)($lead, (string) $request->input('draft_link'));
            } catch (RuntimeException $e) {
                return back()->withInput()->withErrors(['draft_link' => $e->getMessage()]);
            }

            return redirect()->to($request->fullUrl())->withInput($draft);
        }

        $data = $request->validate([
            'island_name' => 'required|string|min:3|max:120', 'listing_type' => 'required|in:sale,rent', 'country_code' => 'required|exists:countries,code',
            'region' => 'nullable|string|max:120', 'area_ha' => 'nullable|numeric|min:0|max:99999999', 'price' => 'required|numeric|min:1|max:1000000000000',
            'currency' => ['required', Rule::in(Currency::SUPPORTED)], 'description' => 'required|string|min:30|max:3000',
            'photos' => 'required|array|min:1|max:6', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
            'contact_name' => 'required|string|max:120', 'contact_email' => 'required|email|max:160', 'phone' => 'nullable|string|max:40',
            'rights' => 'accepted',
        ]);
        try {
            $first = ! $lead->host_id;
            $list($lead, collect($data)->except(['photos', 'rights'])->all(), $request->file('photos', []));
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['island_name' => $e->getMessage()]);
        }

        return redirect()->to($request->fullUrl())->with('status', __('Thank you. We will check your island and let you know when it is live.'))
            ->with('dashboard', $first && app(OutreachSettings::class)->quick_listing_signin);
    }
}
