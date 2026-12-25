<?php

namespace App\Notifications;

use App\Models\Plan;
use App\Models\PlanRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlanRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public PlanRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request->loadMissing('host.user', 'plan');

        if (Plan::allFree()) {
            return (new MailMessage)->subject("Plan request: {$r->host->display_name} wants {$r->plan->name}")
                ->line("{$r->host->display_name} ({$r->host->user->email}) asked for the {$r->plan->name} plan, which puts their islands first with a Featured badge.")
                ->line($r->note ?: 'No note.')->line('Every plan is free, so there is no invoice. Activate it in the admin if you agree.')->action('Open plan requests', url('/admin/plan-requests'));
        }

        return (new MailMessage)->subject("Plan request: {$r->host->display_name} wants {$r->plan->name}")
            ->line("{$r->host->display_name} ({$r->host->user->email}) asked for the {$r->plan->name} plan ({$r->plan->currency} ".number_format((float) $r->plan->price, 2).').')
            ->line($r->note ?: 'No note.')->line('Send them an invoice, then activate the plan in the admin.')->action('Open plan requests', url('/admin/plan-requests'));
    }
}
