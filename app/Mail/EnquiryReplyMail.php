<?php

namespace App\Mail;

use App\Models\EnquiryReply;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnquiryReplyMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public EnquiryReply $reply, public ?string $answerTo = null) {}

    public function envelope(): Envelope
    {
        $island = $this->reply->enquiry->island;

        return new Envelope(
            subject: 'Reply about '.$island->getTranslation('title', 'en'),
            replyTo: $this->answerTo ? [new Address($this->answerTo)] : [],
        );
    }

    public function content(): Content
    {
        $enquiry = $this->reply->enquiry;

        return new Content(markdown: 'mail.enquiry-reply', with: [
            'island' => $enquiry->island->getTranslation('title', 'en'),
            'host' => $enquiry->island->host?->display_name ?? 'The host',
            'body' => $this->reply->body,
            'canAnswer' => $this->answerTo !== null,
        ]);
    }
}
