<?php

namespace App\Actions\Inbox;

use App\Actions\Agent\SendDraft;
use App\Actions\Chat\AccountChatMessage;
use App\Actions\Deals\PostDealMessage;
use App\Actions\Mail\BrokerMail;
use App\Models\AgentChat;
use App\Models\AgentDraft;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\Task;
use App\Models\User;
use App\Support\ChannelNotConnected;
use App\Support\Channels\Meta;
use App\Support\Channels\WhatsApp;

/**
 * Sends a reply from Admin, Inbox (email, WhatsApp, Facebook, Instagram, or a chat as our team). It always goes back on the conversation's own channel, to that conversation's person:
 * there is no way to pick another channel or address here.
 */
class ReplyInConversation
{
    public function __construct(private BrokerMail $mail, private SendDraft $sendDraft, private PostDealMessage $postDealMessage) {}

    public function __invoke(Conversation $conversation, User $by, string $body, ?string $subject = null, ?int $draftId = null): void
    {
        $this->send($conversation, $by, $body, $subject, $draftId);
        // You have answered them, so the task asking you to is done. A refused reply throws before this.
        Task::whereNull('done_at')->where('conversation_id', $conversation->id)->update(['done_at' => now()]);
    }

    private function send(Conversation $conversation, User $by, string $body, ?string $subject, ?int $draftId): void
    {
        if (in_array($conversation->channel, ['whatsapp', 'facebook', 'instagram'], true)) {
            $conversation->channel === 'whatsapp' ? app(WhatsApp::class)->send($conversation, $body) : app(Meta::class)->reply($conversation, $body);
            if ($draftId) {
                AgentDraft::whereKey($draftId)->where('conversation_id', $conversation->id)->where('status', 'draft')
                    ->update(['body' => $body, 'status' => 'sent', 'reviewed_by' => $by->id, 'reviewed_at' => now()]);
            }
            $conversation->markRead();

            return;
        }
        if ($conversation->channel === 'site') {
            AccountChatMessage::teamReply(AgentChat::findOrFail($conversation->chatId()), $body);
            $conversation->markRead();

            return;
        }
        if ($conversation->channel === 'deal') {
            ($this->postDealMessage)(Deal::findOrFail($conversation->dealId()), $by, $body);
            $conversation->markRead();

            return;
        }
        if ($conversation->channel !== 'email') {
            throw new ChannelNotConnected(Conversation::CHANNELS[$conversation->channel] ?? $conversation->channel);
        }
        $subject = trim((string) $subject) ?: 'Re: '.($conversation->last_preview ?: 'your message');
        $draft = $draftId ? AgentDraft::whereKey($draftId)->where('status', 'draft')->where('to_email', $conversation->contact_key)->first() : null;
        $draft
            ? ($this->sendDraft)($draft, $by, $subject, $body)
            : $this->mail->send($conversation->contact_key, $subject, $body);
        $conversation->markRead();
    }
}
