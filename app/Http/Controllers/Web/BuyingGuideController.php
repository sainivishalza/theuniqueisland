<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\CountryGuide;
use App\Support\PartnerMatch;
use Illuminate\View\View;

/** A country's buying guide, shown only once the owner approved it after a partner firm checked it. */
class BuyingGuideController extends Controller
{
    public function show(string $code): View
    {
        $guide = CountryGuide::approvedFor($code) ?? abort(404);
        $country = Country::where('code', $guide->country_code)->value('name') ?? $guide->country_code;
        $firms = PartnerMatch::firms($guide->country_code, null, null)->pluck('provider');

        return view('buying-guides.show', compact('guide', 'country', 'firms'));
    }
}
