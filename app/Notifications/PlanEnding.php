<?php

namespace App\Notifications;

use App\Models\Host;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A week before a paid plan ends, and again when it has ended and the host is back on the default plan. */
class PlanEnding extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Host $host, public string $planName, public bool $ended = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->ended
            ? (new MailMessage)->subject("Your {$this->planName} plan has ended")->line('Your account is back on the free plan. Your live islands stay online, but you cannot add new ones beyond the free limit, and they are no longer featured.')->action('See plans', route('host.plan'))
            : (new MailMessage)->subject("Your {$this->planName} plan ends on ".$this->host->plan_ends_at->toFormattedDateString())->line('Ask for a renewal before then so your islands stay featured and you can keep adding islands.')->action('Renew your plan', route('host.plan'));
    }
}
