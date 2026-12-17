<?php

namespace App\Notifications;

use App\Models\Island;
use App\Support\ListingRisk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the moderators that a listing is waiting for review, with a link to the filtered admin list. */
class ListingSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Island $island, public ?string $note = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->island->getTranslation('title', 'en');

        $subject = $this->note ? "Listing changed and back in review: {$title}" : "Listing waiting for review: {$title}";

        return (new MailMessage)->subject($subject)
            ->line($this->note
                ? "{$this->island->host?->display_name} edited a published listing (\"{$title}\", {$this->note}). It was taken offline until you approve it again."
                : "{$this->island->host?->display_name} submitted \"{$title}\" for review.")
            ->line('Check the ownership documents and photos before approving.')
            ->when($flags = app(ListingRisk::class)->flags($this->island), fn (MailMessage $m) => $m->line('Worth a closer look: '.implode('; ', $flags).'.'))
            ->action('Open pending listings', url('/admin/islands?filters[status][value]=pending'));
    }
}
