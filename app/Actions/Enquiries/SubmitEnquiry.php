<?php

namespace App\Actions\Enquiries;

use App\Actions\Alerts\HotBuyerAlert;
use App\Mail\EnquiryConfirmation;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\User;
use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use App\Support\EnquiryScreening;
use App\Support\Integrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * Everything that happens when a visitor sends an enquiry or booking request.
 *
 * Interface: `(island, validated data, optional signed-in user) -> Enquiry`.
 * Hidden inside: dropping the bot-check field, saving, emailing the host and the site admin (queued, de-duplicated),
 * and a receipt for signed-in visitors (never for anonymous ones: see the comment in the method). The website and the API both call this, so they cannot drift apart.
 * Two kinds go to the admin only: a `report` about a listing (the host must not receive it) and a message the scam screen holds (status `flagged`, released to the host with `release()`).
 */
class SubmitEnquiry
{
    public function __construct(private SiteSettings $site, private EnquiryScreening $screening, private HotBuyerAlert $hotBuyer) {}

    /** @param array<string, mixed> $data */
    public function __invoke(Island $island, array $data, ?User $user = null): Enquiry
    {
        unset($data['cf-turnstile-response'], $data['also'], $data['claim']);
        // A voice note is kept on the private disk, never in the public folder; staff listen to it from the admin.
        if (($data['voice_note'] ?? null) instanceof UploadedFile) {
            $data['voice_note'] = app(PanelSettings::class)->voice_notes ? $data['voice_note']->store('voice-notes', 'local') : null;
        }
        if ($needs = array_values(array_intersect_key(Enquiry::NEEDS, array_flip((array) ($data['needs'] ?? []))))) {
            $data['message'] = trim(($data['message'] ?? '')."\n\nPlease help arrange: ".implode(', ', $needs).'.');
        }
        unset($data['needs']);
        if (app()->bound('session.store')) {
            $data += array_intersect_key((array) session('lead_source', []), array_flip(['utm_source', 'utm_medium', 'utm_campaign', 'referrer_host']));
            $data['headline_variant'] ??= in_array(request()->cookie('hv'), ['a', 'b'], true) ? request()->cookie('hv') : null;
        }
        if (! isset($data['ref']) && app()->bound('session.store')) {
            $data['ref'] = session('ref');
        }

        // The server, not the browser, records which consent wording the person saw.
        $data['follow_up_series'] = ! empty($data['follow_up_consent']) && app(PanelSettings::class)->follow_up_series;

        $isReport = ($data['type'] ?? null) === 'report';
        $held = ! $isReport && $this->screening->flagged((string) ($data['message'] ?? ''));

        $enquiry = $island->enquiries()->create($data + ['user_id' => $user?->id, 'status' => $held ? 'flagged' : 'new'])->refresh();

        $recipients = $isReport || $held ? [$this->site->contact_email] : [$island->host?->user?->email, $this->site->contact_email];
        foreach (array_unique(array_filter($recipients)) as $to) {
            Mail::to($to)->queue(new EnquiryReceived($enquiry));
        }

        $this->hotBuyer->enquiry($enquiry);
        $panels = app(PanelSettings::class);
        if ($panels->enquiry_telegram && ! $isReport && ! $held) {
            app(Integrations::class)->tellOwner('New enquiry on '.$island->getTranslation('title', 'en').' from '.$enquiry->name."\n".url('/admin/enquiries'), []);
        }

        // A receipt goes ONLY to a signed-in person, at the address on their own account. Anonymous visitors could type
        // anybody's address, which would let the site be used to send mail to strangers; they see the on-page confirmation instead.
        if (! $isReport && ! $held && $user && strcasecmp($user->email, $enquiry->email) === 0 && ! $this->isOwnerOrAdmin($island, $user->email)) {
            Mail::to($user->email)->queue(new EnquiryConfirmation($enquiry));
        } elseif ($panels->auto_first_reply && ! $isReport && ! $held && ! request()->is('api/*') && ! $this->isOwnerOrAdmin($island, $enquiry->email)
            && Cache::add('first-reply:'.sha1(strtolower($enquiry->email)), true, now()->addDay())) {
            // Switched on by the owner. The address is typed by a visitor, so the letter repeats nothing they wrote.
            Mail::to($enquiry->email)->queue(new EnquiryConfirmation($enquiry, nameless: true));
        }

        return $enquiry;
    }

    /** An admin decided a held enquiry is genuine: it now goes to the host like any other. */
    public function release(Enquiry $enquiry): Enquiry
    {
        if ($enquiry->status !== 'flagged') {
            return $enquiry;
        }

        $enquiry->update(['status' => 'new']);

        if ($email = $enquiry->island->host?->user?->email) {
            Mail::to($email)->queue(new EnquiryReceived($enquiry));
        }
        $this->hotBuyer->enquiry($enquiry);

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
