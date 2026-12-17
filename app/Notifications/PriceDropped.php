<?php

namespace App\Notifications;

use App\Models\Island;
use App\Support\Currency;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PriceDropped extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Island $island, public float $oldPrice, public float $newPrice) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->island->getTranslation('title', 'en');
        $currency = $this->island->sale_currency ?? 'USD';

        return (new MailMessage)->subject("Price dropped: {$title}")
            ->line("An island you saved is now cheaper: \"{$title}\" went from ".Currency::format($this->oldPrice, $currency).' to '.Currency::format($this->newPrice, $currency).'.')
            ->action('View the island', route('islands.show', $this->island->slug))
            ->line('You get at most one price email per island a week. Turn these emails off on your favourites page.');
    }
}
