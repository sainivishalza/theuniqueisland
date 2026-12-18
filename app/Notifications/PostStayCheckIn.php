<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PostStayCheckIn extends Notification implements ShouldQueue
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
            ->line('The dates you asked about have passed. If you stayed, we would like to know how it went, good or bad.')
            ->action('Reply on the contact page', route('contact'))
            ->line('This is the only message about those dates.');
    }
}
