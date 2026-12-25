<?php

namespace App\Actions\Agent;

use App\Actions\Mail\BrokerMail;
use App\Models\AgentDraft;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\OutreachLead;
use App\Models\Provider;
use App\Models\User;
use App\Support\Agent\AgentLog;
use App\Support\Agent\Outreach;
use App\Support\Agent\OutreachNotAllowed;
use RuntimeException;

/** A person approved a reply (perhaps after editing it), or automatic outreach sends an invitation (no person): it goes from the site's mailbox and is filed in Mail like any other. */
class SendDraft
{
    public function __construct(private BrokerMail $mail) {}

    public function __invoke(AgentDraft $draft, ?User $by, string $subject, string $body): AgentDraft
    {
        if ($draft->status === 'sent' || ! $draft->to_email) {
            throw new RuntimeException('This reply cannot be sent.');
        }
        if ($reason = Outreach::blocked($draft)) {
            throw new OutreachNotAllowed($reason);
        }
        $this->mail->send($draft->to_email, $subject, $body);
        $draft->update(['subject' => $subject, 'body' => $body, 'status' => 'sent', 'reviewed_by' => $by?->id, 'reviewed_at' => now()]);
        AgentLog::record('sent', $draft, ['source' => $draft->source_type, 'edited' => $draft->original_body !== null && $draft->original_body !== $body]);
        if ($draft->source_type === 'enquiry' && ($enquiry = Enquiry::find($draft->source_id)) && $enquiry->status === 'new') {
            $enquiry->update(['status' => 'contacted']);
        }
        match ($draft->source_type) {
            'followup' => Host::whereKey($draft->source_id)->update(['followed_up_at' => now()]),
            'lawyer' => Provider::whereKey($draft->source_id)->where('invite_status', 'none')->update(['invite_status' => 'sent']),
            'lead_invite' => $this->contacted(OutreachLead::find($draft->source_id)),
            'lead_followup' => OutreachLead::whereKey($draft->source_id)->update(['followed_up_at' => now()]),
            default => null,
        };

        return $draft;
    }

    private function contacted(?OutreachLead $lead): void
    {
        $lead?->update(['status' => 'contacted', 'contacted_at' => now()]);
        $lead?->syncProvider('sent');
    }
}
