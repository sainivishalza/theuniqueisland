<?php

namespace App\Actions\Enquiries;

use App\Mail\EnquiryConfirmation;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Mail;

/**
 * Everything that happens when a visitor sends an enquiry or booking request.
 *
 * Interface: `(island, validated data, optional signed-in user) -> Enquiry`.
 * Hidden inside: dropping the bot-check field, saving, emailing the host and the site admin (queued, de-duplicated),
 * and a receipt for signed-in visitors (never for anonymous ones: see the comment in the method). The website and the API both call this, so they cannot drift apart.
 */
class SubmitEnquiry
{
    public function __construct(private SiteSettings $site) {}

    /** @param array<string, mixed> $data */
    public function __invoke(Island $island, array $data, ?User $user = null): Enquiry
    {
        unset($data['cf-turnstile-response']);

        $enquiry = $island->enquiries()->create($data + ['user_id' => $user?->id])->refresh();

        foreach (array_unique(array_filter([$island->host?->user?->email, $this->site->contact_email])) as $to) {
            Mail::to($to)->queue(new EnquiryReceived($enquiry));
        }

        // A receipt goes ONLY to a signed-in person, at the address on their own account. Anonymous visitors could type
        // anybody's address, which would let the site be used to send mail to strangers; they see the on-page confirmation instead.
        if ($user && strcasecmp($user->email, $enquiry->email) === 0 && ! $this->isOwnerOrAdmin($island, $user->email)) {
            Mail::to($user->email)->queue(new EnquiryConfirmation($enquiry));
        }

        return $enquiry;
    }

    private function isOwnerOrAdmin(Island $island, string $email): bool
    {
        foreach (array_filter([$island->host?->user?->email, $this->site->contact_email]) as $own) {
            if (strcasecmp($own, $email) === 0) {
                return true;
            }
        }

        return false;
    }
}
