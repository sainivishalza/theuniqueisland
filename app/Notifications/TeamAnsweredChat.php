<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a customer that our team answered in "Ask us". The answer itself stays on the site. */
class TeamAnsweredChat extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Our team answered your question')
            ->line('There is a new answer from The Unique Island team in your account.')
            ->action('Read the answer', route('account.assistant'));
    }
}
