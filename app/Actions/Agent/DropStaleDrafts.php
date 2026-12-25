<?php

namespace App\Actions\Agent;

use App\Models\AgentChat;
use App\Models\AgentDraft;
use App\Models\ChannelMessage;
use App\Models\Enquiry;
use App\Models\MailMessage;
use Illuminate\Support\Carbon;

/**
 * Takes replies off the waiting list once they are no longer needed: you answered the person yourself, or a draft is a week old.
 * Only replies to people who wrote to us; invitations and follow-ups to brokers wait for you however long it takes.
 */
class DropStaleDrafts
{
    private const REPLIES = ['mail', 'enquiry', 'chat', 'whatsapp', 'facebook', 'instagram'];

    public function __invoke(): int
    {
        $dropped = 0;
        foreach (AgentDraft::whereIn('source_type', self::REPLIES)->whereIn('status', ['draft', 'handed_off'])->get() as $draft) {
            $reason = match (true) {
                $this->answered($draft) => 'Dropped on its own: you already answered them.',
                $draft->status === 'draft' && $draft->created_at->lt(now()->subDays(7)) => 'Dropped on its own: it waited more than 7 days.',
                default => null,
            };
            if ($reason) {
                $draft->update(['status' => 'discarded', 'handoff_reason' => $reason, 'reviewed_at' => now()]);
                $dropped++;
            }
        }

        return $dropped;
    }

    private function answered(AgentDraft $draft): bool
    {
        return match ($draft->source_type) {
            'mail' => ($mail = MailMessage::find($draft->source_id)) !== null
                && MailMessage::where('direction', 'out')->where('email', $mail->email)->where('sent_at', '>', $mail->sent_at)->exists(),
            'enquiry' => Enquiry::whereKey($draft->source_id)->where('status', '!=', 'new')->exists(),
            'chat' => collect(AgentChat::find($draft->source_id)?->messages ?? [])
                ->contains(fn (array $m) => $m['role'] === 'team' && isset($m['at']) && Carbon::parse($m['at'])->gte($draft->created_at)),
            default => ($message = ChannelMessage::find($draft->source_id)) !== null
                && ChannelMessage::where('conversation_id', $message->conversation_id)->where('direction', 'out')->where('sent_at', '>', $message->sent_at)->exists(),
        };
    }
}
