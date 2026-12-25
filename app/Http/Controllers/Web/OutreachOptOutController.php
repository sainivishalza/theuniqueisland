<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OutreachLead;
use App\Models\OutreachSuppression;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The no-thanks link in our invitations to brokers and law firms. Opening it only shows a button, because mail scanners open links;
 * pressing the button stops all emails to that address and domain for good.
 */
class OutreachOptOutController extends Controller
{
    public function show(Request $request, OutreachLead $lead): View
    {
        return view('outreach.no-thanks', ['action' => $request->fullUrl()]);
    }

    public function store(OutreachLead $lead): View
    {
        if (! in_array($lead->status, ['joined', 'interested'], true)) {
            $lead->update(['status' => 'declined']);
        }
        OutreachSuppression::addEmail($lead->email, 'declined');
        OutreachSuppression::addDomain($lead->domain, 'declined');
        $lead->syncProvider('declined');

        return view('newsletter.status', ['title' => 'Thank you', 'message' => 'We will not write to you again.']);
    }
}
