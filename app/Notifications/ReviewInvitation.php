<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent once, to a signed-up guest whose enquiry the host marked completed: only they may leave a review. */
class ReviewInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enquiry $enquiry) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $island = $this->enquiry->island;

        return (new MailMessage)->subject('How was '.$island->getTranslation('title', 'en').'?')
            ->line('The host marked your enquiry as completed. If you visited or dealt with them, an honest review helps the next person.')
            ->action('Write a review', route('islands.show', $island->slug).'#questions')
            ->line('This is a one-off message about your enquiry.');
    }
}
