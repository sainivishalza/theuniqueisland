<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Country;
use App\Models\Island;
use App\Models\User;
use App\Notifications\PartnerSiteApplied;
use App\Rules\Turnstile;
use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Partner websites: a page that explains the network and takes applications, and the widget a partner pastes to show our islands on its own site.
 * Visitors who come through the widget carry the partner's code, so their enquiries show which partner sent them.
 */
class PartnerSiteController extends Controller
{
    public function show(): View
    {
        abort_unless(app(PanelSettings::class)->partner_sites, 404);

        return view('partners.index', ['islands' => Island::live()->count()]);
    }

    public function apply(Request $request): RedirectResponse
    {
        abort_unless(app(PanelSettings::class)->partner_sites, 404);
        $data = $request->validate([
            'site_name' => 'required|string|max:120', 'website' => 'required|url:https,http|max:255', 'contact_name' => 'required|string|max:120',
            'contact_email' => 'required|email|max:160', 'about' => 'required|string|min:20|max:1500', 'cf-turnstile-response' => [new Turnstile],
        ]);
        [, $cols] = ApiKey::generate();
        $partner = ApiKey::create($cols + [
            'name' => $data['site_name'], 'website' => $data['website'], 'contact_name' => $data['contact_name'], 'contact_email' => Str::lower($data['contact_email']),
            'about' => $data['about'], 'status' => 'pending', 'is_active' => false, 'rate_limit_per_minute' => 120,
        ]);
        $admins = User::role(['super_admin', 'admin'])->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new PartnerSiteApplied($partner));
        }

        return back()->with('status', __('Thank you. We will look at your website and email you.'));
    }

    /** The listings widget, framed inside the partner's own page. A paused or unknown partner shows nothing. */
    public function widget(Request $request, string $code): Response
    {
        $partner = ApiKey::livePartner()->where('partner_code', $code)->first();
        abort_unless($partner && app(PanelSettings::class)->partner_sites, 404);
        $partner->increment('widget_views');
        $filters = $request->validate(['country' => 'nullable|exists:countries,code', 'type' => 'nullable|in:sale,rent']);
        $islands = Island::live()->forCards()->with(['country', 'media'])
            ->when($filters['country'] ?? null, fn ($q, $c) => $q->where('country_code', $c))
            ->when(($filters['type'] ?? null) === 'sale', fn ($q) => $q->whereIn('listing_type', ['sale', 'both']))
            ->when(($filters['type'] ?? null) === 'rent', fn ($q) => $q->whereIn('listing_type', ['rent', 'both']))
            ->latest('published_at')->paginate(12)->withQueryString();

        return response()->view('embed.partner', [
            'partner' => $partner, 'islands' => $islands, 'filters' => $filters, 'siteName' => app(SiteSettings::class)->site_name,
            'countries' => Country::whereIn('code', Island::live()->select('country_code'))->orderBy('name')->pluck('name', 'code'),
        ]);
    }
}
