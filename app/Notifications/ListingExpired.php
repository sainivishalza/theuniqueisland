<?php

namespace App\Notifications;

use App\Models\Island;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingExpired extends Notification implements ShouldQueue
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

        return (new MailMessage)->subject("Your listing is offline: {$title}")
            ->line("\"{$title}\" has expired and is no longer shown on the site.")
            ->line('You can bring it back at any time from your dashboard.')
            ->action('Renew my listing', route('host.dashboard'));
    }
}
