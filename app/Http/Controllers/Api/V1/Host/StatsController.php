<?php

namespace App\Http\Controllers\Api\V1\Host;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    /** Totals across the host's islands. */
    public function __invoke(Request $request)
    {
        $islands = $request->user()->host->islands()->withCount(['enquiries', 'favouritedBy'])->get();

        return response()->json(['data' => [
            'islands' => $islands->count(), 'live' => $islands->where('status', 'live')->count(),
            'views' => (int) $islands->sum('views'), 'enquiries' => (int) $islands->sum('enquiries_count'), 'favourites' => (int) $islands->sum('favourited_by_count'),
            'new_enquiries' => $request->user()->host->islands()->join('enquiries', 'enquiries.island_id', '=', 'islands.id')->where('enquiries.status', 'new')->count(),
        ]]);
    }
}
