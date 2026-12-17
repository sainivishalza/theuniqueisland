<?php

namespace App\Notifications;

use App\Models\Island;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a host that the lease or permit they entered for a listing ends soon, so the documents can be renewed and re-uploaded. */
class DocumentsExpiring extends Notification implements ShouldQueue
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
        $date = $this->island->documents_expire_on->toFormattedDateString();

        return (new MailMessage)->subject("Ownership documents for {$title} end on {$date}")
            ->line("You told us the lease or permit for \"{$title}\" is valid until {$date}.")
            ->line('Buyers and renters ask for current documents. Please renew them, then upload the new ones and update the date.')
            ->action('Update the documents', route('host.islands.wizard', [$this->island, 3]));
    }
}
