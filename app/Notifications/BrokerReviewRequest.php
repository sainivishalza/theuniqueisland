<?php

namespace App\Notifications;

use App\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** After a closed deal, asks the buyer how the broker or owner did. One short question, one link, no reminder. */
class BrokerReviewRequest extends Notification implements ShouldQueue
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
        $host = $this->deal->host?->display_name ?? 'the seller';

        return (new MailMessage)->subject('How did '.$host.' do?')
            ->greeting('Hello '.($this->deal->buyer_name ?: 'there'))
            ->line('Congratulations on your island. Would you share a few words about working with '.$host.'? It helps the next buyer choose with confidence.')
            ->action('Write a short review', URL::temporarySignedRoute('deal.review', now()->addDays(60), ['deal' => $this->deal->id]))
            ->line('We read every review before it appears, and we never show your email address.');
    }
}
