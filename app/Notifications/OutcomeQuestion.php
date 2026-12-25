<?php

namespace App\Notifications;

use App\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** "Did it sell?" to the broker or the buyer, with a private link to answer in one click. */
class OutcomeQuestion extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Deal $deal, public string $who) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $island = $this->deal->loadMissing('island')->island?->getTranslation('title', 'en') ?? 'the island';

        return (new MailMessage)->subject('A quick question about '.$island)
            ->line($this->who === 'broker' ? "Some time ago we introduced {$this->deal->buyer_name} to you for {$island}. Where does it stand?" : "Some time ago you asked about {$island}. Where does it stand?")
            ->action('Answer in one click', URL::temporarySignedRoute('deal.outcome', now()->addDays(45), ['deal' => $this->deal->id, 'who' => $this->who]));
    }
}
