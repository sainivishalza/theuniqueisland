<?php

namespace App\Mail;

use App\Models\Island;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The islands a visitor asked to be sent. Holds only our own listing names and links. */
class IslandList extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param array<int, int> $islandIds */
    public function __construct(public array $islandIds) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'The islands you picked');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.island-list', with: ['islands' => Island::live()->where('is_private', false)->whereIn('id', $this->islandIds)->get()]);
    }
}
