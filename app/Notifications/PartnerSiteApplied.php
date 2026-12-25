<?php

namespace App\Notifications;

use App\Models\ApiKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the owner that a website asked to show our islands. */
class PartnerSiteApplied extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ApiKey $partner) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->partner;

        return (new MailMessage)->subject("Partner website application: {$p->name}")
            ->line("{$p->contact_name} applied to show our islands on {$p->website}.")->line('Email: '.$p->contact_email)->line($p->about ?: '')
            ->action('Open partner websites', url('/admin/api-keys'));
    }
}
