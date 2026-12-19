<?php

namespace App\Notifications;

use App\Models\Host;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A host's answer to a "wanted" post. Our own address gets a blind copy, so staff can follow the lead. */
class WantedReply extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Host $host, public string $body, public string $replyTo, public ?string $copyTo) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Host text is plain words: Markdown characters are escaped so a link cannot hide behind other words.
        $safe = addcslashes(strip_tags($this->body), '\\`*_[]()<>#|');

        return (new MailMessage)->subject('A reply to your island wanted post')
            ->replyTo($this->replyTo, $this->host->display_name)
            ->when($this->copyTo, fn (MailMessage $m) => $m->bcc($this->copyTo))
            ->line($this->host->display_name.' wrote:')
            ->line($safe)
            ->line('We do not take payments on this site. Never pay a deposit before verifying title.')
            ->action('How we verify', url('/how-we-verify'));
    }
}
