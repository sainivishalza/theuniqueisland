<?php

namespace App\Notifications;

use App\Models\Island;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ListingExpiring extends Notification implements ShouldQueue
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

        return (new MailMessage)->subject("Your listing expires soon: {$title}")
            ->line("\"{$title}\" will be taken offline on {$this->island->expires_at->toFormattedDateString()}.")
            ->line('If it is still available, renew it with one click so buyers and renters keep seeing it.')
            ->action('Renew my listing', URL::temporarySignedRoute('host.renew-link', now()->addDays(30), ['island' => $this->island->id]));
    }
}
