<?php

namespace App\Http\Controllers\Api\V1\Host;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\EnquiryResource;
use App\Models\Enquiry;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    /** Enquiries on the host's islands. Filter with ?status=new. */
    public function index(Request $request)
    {
        $q = Enquiry::whereIn('island_id', $request->user()->host->islands()->select('id'))->with('island')->latest();
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }

        return EnquiryResource::collection($q->paginate(20));
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $this->authorize('update', $enquiry);
        $enquiry->update($request->validate(['status' => 'required|in:new,contacted,completed,closed']));

        return new EnquiryResource($enquiry->load('island'));
    }
}
