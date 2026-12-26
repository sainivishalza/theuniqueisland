<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnquiryFollowUp extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enquiry $enquiry, public string $step = 'week') {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $island = $this->enquiry->island;

        $opening = match ($this->step) {
            'early' => 'A short note two days after your enquiry. If you have a question about the island, reply to this email and we will help.',
            'late' => 'It has been a month since your enquiry. If you are still looking, there may be new islands that fit better.',
            default => 'You asked us to check in a week after your enquiry. If you are still interested, the buyer checklist shows what to verify before paying anyone.',
        };
        $last = $this->step === 'late' || ! $this->enquiry->follow_up_series;

        return (new MailMessage)->subject('Your enquiry about '.$island->getTranslation('title', 'en'))
            ->line($opening)
            ->action('Open the checklist', route('due-diligence', ['island' => $island->slug]))
            ->line(($last ? 'You will not get another follow-up about this enquiry.' : 'Reply to stop these follow-ups.').' Never pay a deposit before the title is verified.');
    }
}
