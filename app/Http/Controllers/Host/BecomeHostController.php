<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\Host;
use App\Models\User;
use Illuminate\Http\Request;

class BecomeHostController extends Controller
{
    public function show(Request $request)
    {
        // A referral link /host/become?ref=CODE is remembered until the person applies.
        if (is_string($ref = $request->query('ref')) && preg_match('/^[a-z0-9]{8}$/', $ref)) {
            $request->session()->put('referral_code', $ref);
        }

        return view('host.become', ['host' => $request->user()?->host]);
    }

    public function apply(Request $request)
    {
        abort_if($request->user()->host, 409, 'You already applied.');

        $data = $request->validate([
            'display_name' => 'required|string|max:120',
            'company' => 'nullable|string|max:160',
            'licence_no' => 'nullable|string|max:80',
            'is_broker' => 'nullable|boolean',
            'bio' => 'required|string|min:30|max:1500',
            'id_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $referrer = User::where('referral_code', $request->session()->pull('referral_code'))->where('id', '!=', $request->user()->id)->value('id');

        $host = Host::create(['user_id' => $request->user()->id, 'status' => 'pending', 'referred_by' => $referrer] + collect($data)->except('id_document')->all());
        $host->addMediaFromRequest('id_document')->toMediaCollection('id_document');

        return redirect()->route('host.become')->with('status', 'Application received. We will email you once it has been reviewed.');
    }
}
