<?php

namespace App\Notifications;

use App\Models\Island;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the owner that a listing was sold or taken down while a buyer we brought was still on it. */
class OurBuyerListingChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Island $island, public string $buyers) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Check this: a listing with our buyer is now '.$this->island->status)
            ->line($this->island->getTranslation('title', 'en').' is now '.$this->island->status.'.')
            ->line('Buyers we brought: '.$this->buyers)
            ->line('Ask the broker whether one of them bought it.')
            ->action('Open the deals', url('/admin/deals'));
    }
}
