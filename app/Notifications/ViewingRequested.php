<?php

namespace App\Notifications;

use App\Actions\Deals\RequestViewing;
use App\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the owner that a buyer asked for a viewing. The owner confirms it; the site books nothing. */
class ViewingRequested extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array<int, string> $dates */
    public function __construct(public Deal $deal, public array $dates, public string $mode) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('A buyer asked for a viewing (deal #'.$this->deal->id.')')
            ->line((RequestViewing::MODES[$this->mode] ?? $this->mode).' on '.implode(', ', $this->dates).'.')
            ->line('Nothing is booked. Agree the date with the broker in the deal chat, then confirm it to the buyer.')
            ->action('Open Admin, Inbox', url('/admin/conversations'));
    }
}
