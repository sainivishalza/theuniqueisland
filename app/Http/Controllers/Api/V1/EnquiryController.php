<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Enquiries\SubmitEnquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Http\Resources\V1\EnquiryResource;
use App\Models\Island;

class EnquiryController extends Controller
{
    /** Send an enquiry or booking request about a live island. Rent requests need check_in and check_out. */
    public function store(StoreEnquiryRequest $request, string $slug, SubmitEnquiry $submit)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();
        // An enquiry sent through a partner's key is marked as that partner's, like a visitor who came from its widget.
        $partner = $request->attributes->get('api_key');
        $enquiry = $submit($island, $request->validated() + ($partner?->partner_code ? ['ref' => $partner->ref()] : []), $request->user('sanctum'));

        return (new EnquiryResource($enquiry->load('island')))->response()->setStatusCode(201);
    }
}
