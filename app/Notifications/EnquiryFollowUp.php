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

    public function __construct(public Enquiry $enquiry) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $island = $this->enquiry->island;

        return (new MailMessage)->subject('Your enquiry about '.$island->getTranslation('title', 'en'))
            ->line('You asked us to check in a week after your enquiry. If you are still interested, the buyer checklist shows what to verify before paying anyone.')
            ->action('Open the checklist', route('due-diligence', ['island' => $island->slug]))
            ->line('You will not get another follow-up about this enquiry. Never pay a deposit before the title is verified.');
    }
}
