<?php

namespace App\Actions\Newsletter;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Starts a newsletter subscription with double opt-in.
 *
 * Interface: `(email, source) -> void`. Nothing is returned on purpose: the caller must give the same answer whether or not the address
 * was already known, so nobody can use the form to find out who subscribes. An address only becomes mailable when its owner clicks the
 * link in the confirmation email (`confirmed_at`), which is also the proof of consent that data-protection law asks for.
 * Hidden inside: normalising the address, never re-mailing a confirmed subscriber, and a 10-minute cooldown per address so the form cannot be used to flood someone's inbox.
 */
class Subscribe
{
    public function __invoke(string $email, string $source = 'footer', string $locale = 'en'): void
    {
        $email = mb_strtolower(trim($email));

        $subscriber = NewsletterSubscriber::firstOrCreate(['email' => $email], ['source' => $source, 'locale' => $locale]);

        if ($subscriber->isActive()) {
            return; // already subscribed: say nothing, send nothing
        }

        if (! Cache::add('newsletter.cooldown.'.sha1($email), true, now()->addMinutes(10))) {
            return; // a confirmation went out a moment ago
        }

        Mail::to($email)->queue(new NewsletterConfirmation($subscriber));
    }
}
