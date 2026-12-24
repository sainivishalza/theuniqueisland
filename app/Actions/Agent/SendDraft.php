<?php

namespace App\Actions\Agent;

use App\Actions\Mail\BrokerMail;
use App\Models\AgentDraft;
use App\Models\Enquiry;
use App\Models\User;
use RuntimeException;

/** A person approved a reply (perhaps after editing it): it goes from the site's mailbox and is filed in Mail like any other. */
class SendDraft
{
    public function __construct(private BrokerMail $mail) {}

    public function __invoke(AgentDraft $draft, User $by, string $subject, string $body): AgentDraft
    {
        if ($draft->status === 'sent' || ! $draft->to_email) {
            throw new RuntimeException('This reply cannot be sent.');
        }
        $this->mail->send($draft->to_email, $subject, $body);
        $draft->update(['subject' => $subject, 'body' => $body, 'status' => 'sent', 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
        if ($draft->source_type === 'enquiry' && ($enquiry = Enquiry::find($draft->source_id)) && $enquiry->status === 'new') {
            $enquiry->update(['status' => 'contacted']);
        }

        return $draft;
    }
}
