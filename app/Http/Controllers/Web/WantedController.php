<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\WantedPost;
use App\Notifications\WantedReply;
use App\Rules\Turnstile;
use App\Settings\SiteSettings;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/** "Island wanted": buyers say what they look for, approved hosts and brokers answer by email. Buyers' names and addresses are never shown. */
class WantedController extends Controller
{
    public function index(Request $request)
    {
        return view('pages.wanted', [
            'posts' => WantedPost::onBoard()->with('country')->latest('approved_at')->limit(50)->get(),
            'countries' => Country::orderBy('name')->pluck('name', 'code'),
            'canReply' => $request->user()?->host?->status === 'approved',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:160', 'listing_type' => 'required|in:sale,rent',
            'country_code' => 'nullable|exists:countries,code', 'budget' => 'nullable|numeric|min:0|max:9999999999', 'currency' => 'required|in:'.implode(',', Currency::SUPPORTED),
            'min_area_ha' => 'nullable|numeric|min:0|max:99999999', 'description' => 'required|string|min:30|max:1000', 'consent' => 'accepted', 'co_buy' => 'nullable|boolean',
            'cf-turnstile-response' => [new Turnstile],
        ]);
        unset($data['cf-turnstile-response'], $data['consent']);
        WantedPost::create(['co_buy' => $request->boolean('co_buy')] + $data + ['status' => 'pending']);

        return back()->with('status', 'Thank you. We read every post before it appears on the board.');
    }

    public function reply(Request $request, int $post, SiteSettings $site)
    {
        $host = $request->user()->host;
        abort_unless($host?->status === 'approved', 403);
        $post = WantedPost::onBoard()->findOrFail($post);
        $data = $request->validate(['message' => 'required|string|min:30|max:1500']);

        Notification::route('mail', $post->email)->notify(new WantedReply($host, $data['message'], $request->user()->email, $site->contact_email));
        $post->increment('replies_count');

        return back()->with('status', 'Sent. The buyer can answer you by email.');
    }
}
