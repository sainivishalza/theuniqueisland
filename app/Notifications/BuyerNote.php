<?php

namespace App\Notifications;

use App\Models\EmailPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One short email to a buyer: a deal update, the "what stopped you?" question, or a reminder of a message left unsent.
 * Every one ends with the link where the buyer chooses which emails they get.
 */
class BuyerNote extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<int, string> $lines */
    public function __construct(public string $email, public string $subject, public string $greeting, public array $lines, public ?string $actionText = null, public ?string $actionUrl = null) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject)->greeting($this->greeting);
        foreach ($this->lines as $line) {
            $mail->line($line);
        }
        if ($this->actionText && $this->actionUrl) {
            $mail->action($this->actionText, $this->actionUrl);
        }

        return $mail->line('Choose which emails you get: '.EmailPreference::link($this->email));
    }
}
