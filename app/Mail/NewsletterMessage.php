<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class NewsletterMessage extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $subjectLine, public string $markdownBody, public string $unsubscribeUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    /** One-click unsubscribe in the mail client itself, as large mailbox providers expect. */
    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>']);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.newsletter-message', with: [
            // The mail layout converts Markdown itself but lets raw HTML through, so HTML tags are turned into plain text and script links are neutralised here.
            'body' => str_replace('<', '&lt;', preg_replace('/\]\(\s*(javascript|data|vbscript):/i', '](#blocked:', $this->markdownBody)),
            'unsubscribeUrl' => $this->unsubscribeUrl,
        ]);
    }
}
