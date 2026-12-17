<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $host = $request->user()->host;

        $islands = $host->islands()->withCount(['enquiries', 'favouritedBy'])->with('media')->latest()->get();

        return view('host.dashboard', [
            'host' => $host,
            'islands' => $islands,
            'stats' => [
                'views' => $islands->sum('views'),
                'enquiries' => $islands->sum('enquiries_count'),
                'favourites' => $islands->sum('favourited_by_count'),
                'new_enquiries' => $host->islands()->withCount(['enquiries as new_count' => fn ($q) => $q->where('status', 'new')])->get()->sum('new_count'),
            ],
        ]);
    }
}
