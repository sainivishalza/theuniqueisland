<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\DealRoom;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The partner firm's own area: its listing in our directory and the deals the owner put it on. */
class PartnerController extends Controller
{
    public function __invoke(Request $request): View
    {
        $provider = $request->user()->provider;
        $deals = DealRoom::dealsFor($request->user())->with('island')->withCount('messages')->latest('updated_at')->paginate(20);

        return view('partner.dashboard', compact('provider', 'deals'));
    }
}
