<?php

namespace App\Notifications;

use App\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a partner firm, or the owner, that a buyer asked to meet a firm. The details stay in the deal's private chat. */
class PartnerMeetingRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Deal $deal, public bool $forOwner, public ?string $firm = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->forOwner
            ? (new MailMessage)->subject('A buyer asked to meet '.$this->firm)->line('The buyer in deal #'.$this->deal->id.' asked to meet '.$this->firm.'. The firm was added to the deal chat.')->action('Open Admin, Inbox', url('/admin/conversations'))
            : (new MailMessage)->subject('A buyer would like to meet you on The Unique Island')->line('A buyer asked to talk with your firm about an island deal. Their questions are in the private deal chat.')->action('Open the chat', route('deals.show', $this->deal));
    }
}
