<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Mail\EnquiryReceived;
use App\Models\Island;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Mail;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request, Island $island, SiteSettings $site)
    {
        abort_unless($island->status === 'live', 404);

        $enquiry = $island->enquiries()->create(collect($request->validated())->except('cf-turnstile-response')->all() + ['user_id' => $request->user()?->id]);

        $recipients = array_filter([$island->host?->user?->email, $site->contact_email]);
        foreach (array_unique($recipients) as $to) {
            Mail::to($to)->queue(new EnquiryReceived($enquiry));
        }

        return back()->with('status', 'Thank you. Your enquiry has been sent and the host will reply by email.');
    }
}
