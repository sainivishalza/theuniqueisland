<?php

namespace App\Notifications;

use App\Models\Island;
use App\Support\Currency;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** "The island you liked has sold: here are similar ones." Sent once, only to people who asked for such emails. */
class IslandSoldAlternatives extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param Collection<int, Island> $similar */
    public function __construct(public Island $island, public Collection $similar) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->island->getTranslation('title', 'en').' has sold: similar islands for sale')
            ->line('"'.$this->island->getTranslation('title', 'en').'", an island you asked about or saved, has been sold. These are still for sale:');
        foreach ($this->similar as $other) {
            $mail->line('- '.$other->getTranslation('title', 'en').', '.$other->country?->name.', '.Currency::format((float) $other->sale_price, (string) ($other->sale_currency ?: 'USD')).': '.route('islands.show', $other->slug));
        }

        return $mail->action('See all islands for sale', route('islands.index', ['listing' => 'sale']))
            ->line('We send this once. To stop price and listing emails, turn them off on your favourites page or reply to tell us.');
    }
}
