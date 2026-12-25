<?php

namespace App\Http\Controllers\Web;

use App\Actions\Alerts\HotBuyerAlert;
use App\Http\Controllers\Controller;
use App\Models\CallbackRequest;
use App\Notifications\CallbackRequested;
use App\Rules\Turnstile;
use App\Settings\SiteSettings;
use App\Support\Slots;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/** "Call me back": a person asks our team to phone them. Stored for the admin and emailed to the contact address. Nothing is sent to the person automatically. */
class CallbackController extends Controller
{
    public function store(Request $request, SiteSettings $site, HotBuyerAlert $hotBuyer)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:160', 'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+()\-\s.]{6,40}$/'],
            'topic' => 'required|in:'.implode(',', array_keys(CallbackRequest::TOPICS)),
            'preferred_time' => 'nullable|string|max:120', 'slot' => ['nullable', Rule::in(array_keys(Slots::open()))], 'message' => 'nullable|string|max:1000',
            'cf-turnstile-response' => [new Turnstile],
        ]);
        unset($data['cf-turnstile-response']);
        if (! empty($data['slot'])) {
            $data['preferred_time'] = Slots::open()[$data['slot']];
        }

        $callback = CallbackRequest::create($data);

        if ($site->contact_email) {
            Notification::route('mail', $site->contact_email)->notify(new CallbackRequested($callback));
        }
        $hotBuyer->callback($callback);

        return back()->with('status', 'Thank you. Our team will call you back. If you need to cancel, reply to any email from us or write to '.$site->contact_email.'.');
    }
}
