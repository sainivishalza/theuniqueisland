<?php

namespace App\Notifications;

use App\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IntroductionSlip extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Deal $deal) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $deal = $this->deal->loadMissing('island', 'host');

        return (new MailMessage)->subject('Buyer introduction: '.$deal->island->getTranslation('title', 'en'))
            ->greeting('Hello '.$deal->host->display_name.',')
            ->line('This confirms that we introduced the buyer below to you.')
            ->line('Buyer: '.$deal->buyer_name)
            ->line('Island: '.$deal->island->getTranslation('title', 'en'))
            ->line('Date of introduction: '.$deal->introduced_at->format('j F Y'))
            ->line('Our reference: deal '.$deal->id.'. Please keep this email with your records. If you already knew this buyer before this date, reply and tell us within 7 days.');
    }
}
