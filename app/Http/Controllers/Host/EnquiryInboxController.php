<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\Request;

class EnquiryInboxController extends Controller
{
    public function index(Request $request)
    {
        $enquiries = Enquiry::whereIn('island_id', $request->user()->host->islands()->select('id'))
            ->with('island')->latest()->paginate(20);

        return view('host.enquiries', compact('enquiries'));
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $this->authorize('update', $enquiry);
        $enquiry->update($request->validate(['status' => 'required|in:new,contacted,completed,closed']));

        return back()->with('status', 'Enquiry updated.');
    }
}
