<?php

namespace App\Notifications;

use App\Models\SavedSearch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class NewIslandMatches extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SavedSearch $search, public Collection $islands) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject("{$this->islands->count()} new islands for \"{$this->search->name}\"")
            ->line('New islands match your saved search:');

        foreach ($this->islands as $island) {
            $mail->line('- '.$island->getTranslation('title', 'en').' ('.route('islands.show', $island->slug).')');
        }

        return $mail->action('View your saved searches', route('searches.index'));
    }
}
