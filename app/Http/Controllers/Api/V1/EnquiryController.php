<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Http\Resources\V1\EnquiryResource;
use App\Mail\EnquiryReceived;
use App\Models\Island;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Mail;

class EnquiryController extends Controller
{
    /** Send an enquiry or booking request about a live island. Rent requests need check_in and check_out. */
    public function store(StoreEnquiryRequest $request, string $slug, SiteSettings $site)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();
        $enquiry = $island->enquiries()->create(collect($request->validated())->except('cf-turnstile-response')->all() + ['user_id' => $request->user('sanctum')?->id]);

        foreach (array_unique(array_filter([$island->host?->user?->email, $site->contact_email])) as $to) {
            Mail::to($to)->queue(new EnquiryReceived($enquiry));
        }

        return (new EnquiryResource($enquiry->refresh()->load('island')))->response()->setStatusCode(201);
    }
}
