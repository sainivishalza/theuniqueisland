<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Host;
use App\Settings\PanelSettings;

class HostController extends Controller
{
    public function index()
    {
        $sort = in_array(request('sort'), ['verified', 'name'], true) ? request('sort') : 'islands';
        $hosts = Host::where('status', 'approved')->withCount(['islands' => fn ($q) => $q->live(), 'brokerReviews as approved_reviews_count' => fn ($q) => $q->where('status', 'approved'), 'referrals as approved_referrals_count' => fn ($q) => $q->where('status', 'approved')])
            ->withAvg(['brokerReviews as approved_reviews_avg' => fn ($q) => $q->where('status', 'approved')], 'rating')
            ->when($sort === 'verified', fn ($q) => $q->orderByRaw('verified_at is null')->orderByDesc('islands_count'))
            ->when($sort === 'name', fn ($q) => $q->orderBy('display_name'))
            ->when($sort === 'islands', fn ($q) => $q->orderByDesc('islands_count')->orderBy('display_name'))
            ->paginate(12)->withQueryString();

        return view('hosts.index', ['hosts' => $hosts, 'sort' => $sort]);
    }

    public function show(Host $host)
    {
        abort_unless($host->status === 'approved', 404);

        return view('hosts.show', ['host' => $host, 'islands' => $host->islands()->live()->forCards()->with(['country', 'media'])->latest('id')->paginate(24),
            'reviews' => app(PanelSettings::class)->broker_reviews ? $host->brokerReviews()->where('status', 'approved')->latest()->get() : collect()]);
    }
}
