<?php

namespace App\Notifications;

use App\Models\CallbackRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CallbackRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public CallbackRequest $callback) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->callback;

        return (new MailMessage)->subject("Call-back request: {$c->name}")->line("{$c->name} asked for a call about: ".(CallbackRequest::TOPICS[$c->topic] ?? $c->topic))
            ->line("Phone: {$c->phone}")->line("Email: {$c->email}")->line($c->preferred_time ? "Best time: {$c->preferred_time}" : 'No preferred time given.')->line($c->message ?: '')->action('Open call-back requests', url('/admin/callback-requests'));
    }
}
