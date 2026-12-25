<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BrokerReview;
use App\Models\Deal;
use Illuminate\Http\Request;

/** The buyer's review of the broker after a closed deal, reached only through the signed link in the email. */
class BrokerReviewController extends Controller
{
    public function show(Deal $deal)
    {
        abort_unless($deal->stage === 'closed' && $deal->host, 404);

        return view('growth.broker-review', ['deal' => $deal->load('host'), 'done' => BrokerReview::where('deal_id', $deal->id)->exists()]);
    }

    public function store(Request $request, Deal $deal)
    {
        abort_unless($deal->stage === 'closed' && $deal->host_id, 404);
        $data = $request->validate(['name' => 'required|string|max:120', 'rating' => 'required|integer|between:1,5', 'body' => 'nullable|string|max:2000']);
        BrokerReview::firstOrCreate(['deal_id' => $deal->id], $data + ['host_id' => $deal->host_id, 'status' => 'pending']);

        return back()->with('status', 'Thank you. Your review will appear once we have read it.');
    }
}
