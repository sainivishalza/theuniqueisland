<?php

namespace App\Actions\Mail;

use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;

/**
 * Mail addressed to an admin's sign-in address goes to the site's mailbox instead, password resets included:
 * the sign-in address may have no mailbox. Everyone else's mail is not touched.
 * The mailbox is Admin, AI agent "needs you" address, else the contact address in Site settings.
 */
class KeepOwnerMailInSiteMailbox
{
    public function handle(MessageSending $event): void
    {
        $mailbox = config('agent.alert_email') ?: app(SiteSettings::class)->contact_email;
        $to = $event->message->getTo();
        if (! $mailbox || $to === []) {
            return;
        }
        $admins = User::whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin']))->pluck('email')->map(fn (string $email) => Str::lower($email));
        $addresses = [];
        foreach ($to as $address) {
            $send = $admins->contains(Str::lower($address->getAddress())) ? new Address($mailbox) : $address;
            $addresses[Str::lower($send->getAddress())] = $send;
        }
        $event->message->to(...array_values($addresses));
    }
}
