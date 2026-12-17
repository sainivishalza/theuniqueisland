<?php

namespace App\Notifications;

use App\Models\Host;
use App\Models\Plan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlanActivated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Host $host, public Plan $plan) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject("Your {$this->plan->name} plan is active")->line("Your host account is now on the {$this->plan->name} plan.");

        $mail->line($this->plan->max_islands === null ? 'You can list as many islands as you like.' : "It allows up to {$this->plan->max_islands} islands.");
        if ($this->plan->featured) {
            $mail->line('Your live islands are shown first and carry a Featured badge.');
        }

        return $mail->line($this->host->plan_ends_at ? 'It runs until '.$this->host->plan_ends_at->toFormattedDateString().'.' : 'It has no end date.')->action('Open your dashboard', route('host.dashboard'));
    }
}
