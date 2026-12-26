<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Receipt sent to the visitor: confirms what was sent and who will answer. Never reveals the host's email address. */
class EnquiryConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Enquiry $enquiry, public bool $nameless = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We sent your enquiry: '.$this->enquiry->island->getTranslation('title', 'en'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.enquiry-confirmation');
    }
}
