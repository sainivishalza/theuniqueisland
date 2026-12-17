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
 * and a confirmation to the visitor. The website and the API both call this, so they cannot drift apart.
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

        // A short receipt for the visitor, unless they are the host or the admin themselves.
        if (! in_array($enquiry->email, [$island->host?->user?->email, $this->site->contact_email], true)) {
            Mail::to($enquiry->email)->queue(new EnquiryConfirmation($enquiry));
        }

        return $enquiry;
    }
}
