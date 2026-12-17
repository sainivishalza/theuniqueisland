<?php

namespace App\Http\Controllers\Web;

use App\Actions\Newsletter\Subscribe;
use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Rules\Turnstile;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request, Subscribe $subscribe)
    {
        $data = $request->validate(['email' => 'required|email:rfc|max:190', 'cf-turnstile-response' => [new Turnstile]]);

        $subscribe($data['email'], 'footer', app()->getLocale());

        // Identical answer for new, known and confirmed addresses.
        return back()->with('status', 'Thank you. If that address is valid, a confirmation link is on its way: click it to finish subscribing.');
    }

    public function confirm(NewsletterSubscriber $subscriber)
    {
        $subscriber->update(['confirmed_at' => $subscriber->confirmed_at ?? now(), 'unsubscribed_at' => null]);

        return view('newsletter.status', ['title' => 'You are subscribed', 'message' => 'Thank you for confirming. You will hear from us occasionally, and every email has an unsubscribe link.']);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber)
    {
        $subscriber->update(['unsubscribed_at' => $subscriber->unsubscribed_at ?? now()]);

        return view('newsletter.status', ['title' => 'You are unsubscribed', 'message' => 'We will not email this address again about the newsletter.']);
    }
}
