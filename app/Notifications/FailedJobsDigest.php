<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent immediately (not queued: the queue may be the thing that is broken). */
class FailedJobsDigest extends Notification
{
    /** @param array<string, int> $summary job class => number of failures */
    public function __construct(public int $count, public array $summary) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject("{$this->count} background jobs failed in the last 24 hours")
            ->line('Some emails or notifications could not be sent. Usual causes: wrong mail settings, a full disk, or an outage at the mail provider.');

        foreach ($this->summary as $job => $n) {
            $mail->line("- {$job}: {$n}");
        }

        return $mail->line('On the server run `php artisan queue:failed` to see details and `php artisan queue:retry all` to try again after fixing the cause.');
    }
}
