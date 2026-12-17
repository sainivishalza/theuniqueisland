<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\Host;
use Illuminate\Http\Request;

class BecomeHostController extends Controller
{
    public function show(Request $request)
    {
        return view('host.become', ['host' => $request->user()?->host]);
    }

    public function apply(Request $request)
    {
        abort_if($request->user()->host, 409, 'You already applied.');

        $data = $request->validate([
            'display_name' => 'required|string|max:120',
            'company' => 'nullable|string|max:160',
            'licence_no' => 'nullable|string|max:80',
            'bio' => 'required|string|min:30|max:1500',
            'id_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $host = Host::create(['user_id' => $request->user()->id, 'status' => 'pending'] + collect($data)->except('id_document')->all());
        $host->addMediaFromRequest('id_document')->toMediaCollection('id_document');

        return redirect()->route('host.become')->with('status', 'Application received. We will email you once it has been reviewed.');
    }
}
