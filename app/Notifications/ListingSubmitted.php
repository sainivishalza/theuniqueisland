<?php

namespace App\Notifications;

use App\Models\Island;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the moderators that a listing is waiting for review, with a link to the filtered admin list. */
class ListingSubmitted extends Notification implements ShouldQueue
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

        return (new MailMessage)->subject("Listing waiting for review: {$title}")
            ->line("{$this->island->host?->display_name} submitted \"{$title}\" for review.")
            ->line('Check the ownership documents and photos before approving.')
            ->action('Open pending listings', url('/admin/islands?filters[status][value]=pending'));
    }
}
