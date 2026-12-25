<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Call this buyer now": sent at once, not queued behind other mail, so it reaches the owner's phone while the buyer is still keen. */
class HotBuyerFound extends Notification
{
    use Queueable;

    public function __construct(public string $name, public ?string $phone, public ?string $email, public string $what, public ?string $message, public string $link) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->priority(1)->subject('Hot buyer: '.($this->phone ? 'call ' : 'write to ').$this->name.' now')
            ->line($this->name.' '.$this->what)
            ->line($this->phone ? 'Phone: '.$this->phone : 'No phone number given.')
            ->line($this->email ? 'Email: '.$this->email : '');
        if (filled($this->message)) {
            $mail->line('Their message: '.mb_substr((string) $this->message, 0, 600));
        }

        return $mail->action('Open it in the admin', $this->link)->line('Never take a deposit or payment through the site. Prices and terms stay yours to agree.');
    }
}
