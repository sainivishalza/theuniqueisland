<?php

namespace App\Notifications;

use App\Models\Island;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IslandStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Island $island) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->island->getTranslation('title', 'en');

        if ($this->island->status === 'live') {
            return (new MailMessage)->subject("Your listing is live: {$title}")
                ->line("Good news: \"{$title}\" has been approved and is now visible to visitors.")
                ->action('View listing', route('islands.show', $this->island->slug));
        }

        return (new MailMessage)->subject("Your listing needs changes: {$title}")
            ->line("\"{$title}\" was not approved yet.")
            ->line($this->island->rejection_reason ? 'Reason from our review team: '.$this->island->rejection_reason : 'Please review the details and ownership documents, then resubmit.')
            ->line('Fix the points above, then submit the listing again.')
            ->action('Edit listing', route('host.islands.wizard', [$this->island, 1]));
    }
}
