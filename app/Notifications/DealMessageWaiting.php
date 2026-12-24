<?php

namespace App\Notifications;

use App\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a member of a deal that a new message waits in its chat. The message itself stays on the site. */
class DealMessageWaiting extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Deal $deal, public string $from) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('A new message about your island deal')
            ->line("{$this->from} wrote in your deal chat on The Unique Island.")
            ->action('Open the chat', route('deals.show', $this->deal))
            ->line('For your safety, keep talks and documents on the site, and never pay a deposit before a lawyer has checked the title.');
    }
}
