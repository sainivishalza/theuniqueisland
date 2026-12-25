<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the owner that the AI services have run out, or that only one still answers. */
class AiRunningOut extends Notification
{
    public function __construct(private int $left) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->left === 0 ? 'The AI assistant has stopped answering' : 'Only one AI service is still answering')
            ->line($this->left === 0
                ? 'Every AI service is over its limit or failing, so the chat box and drafts are waiting.'
                : 'The other AI services are over their limit or failing. If this one stops too, the chat box cannot answer.')
            ->action('Check the AI providers', url('/admin/ai-providers'))
            ->line('Adding a key for another service, or credits for one you have, fixes this.');
    }
}
