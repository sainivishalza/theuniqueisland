<?php

namespace App\Notifications;

use App\Models\IslandQuestion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuestionAsked extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public IslandQuestion $question) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->question->island->getTranslation('title', 'en');

        return (new MailMessage)->subject("A visitor asked a question about {$title}")
            ->line('"'.$this->question->question.'"')
            ->line('If you answer it, the question and your answer are shown on the island page so other visitors benefit too.')
            ->action('Answer the question', route('host.questions'));
    }
}
