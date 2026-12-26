<?php

namespace App\Notifications;

use App\Models\AgentDraft;
use App\Support\Agent\AgentContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The AI agent stopped and handed a conversation to the owner: an offer, money, a contract, a visit, or something it should not answer. */
class DealNeedsYou extends Notification implements ShouldQueue
{
    use Queueable;

    /** A draft dropped before the mail goes out needs no mail, and is not a failed job. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public AgentDraft $draft) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $d = $this->draft->loadMissing('deal.island');
        $who = $d->to_email ?: 'a visitor in the site chat';

        return (new MailMessage)->subject('Needs you: '.($d->deal?->buyer_name ?: $who))
            ->line("The AI agent stopped and left this conversation for you: {$d->handoff_reason}")
            ->line('From: '.$who)
            ->line($d->deal ? 'Deal: '.($d->deal->island?->getTranslation('title', 'en') ?: 'no island').' (stage: '.$d->deal->stage.'). The agent will not reply on this deal again until you turn it back on.' : 'No deal is linked yet.')
            ->line('Their message: '.mb_substr((string) $d->incoming, 0, 600))
            ->line(($lawyers = AgentContext::lawyers($d->deal?->island?->country_code, $d->deal?->buyer_citizenship, $d->deal?->buying_as)) !== '' ? "Lawyers in your directory for that country:\n".$lawyers : '')
            ->action('Open in the admin', url('/admin/agent-drafts'));
    }
}
