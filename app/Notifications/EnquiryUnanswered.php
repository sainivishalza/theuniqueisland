<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A reminder that a visitor is still waiting for an answer: to the host first, and to our team if it goes on. */
class EnquiryUnanswered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enquiry $enquiry, public bool $forTeam = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->enquiry->island->getTranslation('title', 'en');
        $days = (int) $this->enquiry->created_at->diffInDays(now());

        return $this->forTeam
            ? (new MailMessage)->subject("Unanswered for {$days} days: enquiry about {$title}")->line("{$this->enquiry->name} has waited {$days} days for an answer from the host of \"{$title}\", even after a reminder.")->action('Open enquiries', url('/admin/enquiries'))
            : (new MailMessage)->subject("{$this->enquiry->name} is waiting for your answer about {$title}")->line("An enquiry has been waiting {$days} days. Visitors usually choose the host who answers first.")->action('Answer now', route('host.enquiries'));
    }
}
