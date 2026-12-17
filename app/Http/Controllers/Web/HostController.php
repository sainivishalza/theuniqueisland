<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Host;

class HostController extends Controller
{
    public function index()
    {
        return view('hosts.index', ['hosts' => Host::where('status', 'approved')->withCount(['islands' => fn ($q) => $q->live()])->paginate(12)]);
    }

    public function show(Host $host)
    {
        abort_unless($host->status === 'approved', 404);

        return view('hosts.show', ['host' => $host, 'islands' => $host->islands()->live()->withRating()->with(['country', 'media'])->get()]);
    }
}
