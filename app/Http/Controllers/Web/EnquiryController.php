<?php

namespace App\Http\Controllers\Web;

use App\Actions\Enquiries\SubmitEnquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnquiryRequest;
use App\Models\Island;

class EnquiryController extends Controller
{
    public function store(StoreEnquiryRequest $request, Island $island, SubmitEnquiry $submit)
    {
        abort_unless($island->status === 'live', 404);

        $submit($island, $request->validated(), $request->user());

        return back()->with('status', 'Thank you. Your enquiry has been sent and the host will reply by email.');
    }
}
