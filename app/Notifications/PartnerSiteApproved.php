<?php

namespace App\Notifications;

use App\Models\ApiKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The partner's welcome: the one line to paste. The code in it is public; no secret key is sent by email. */
class PartnerSiteApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ApiKey $partner) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public static function embedCode(ApiKey $partner): string
    {
        return '<iframe src="'.route('partners.widget', $partner->partner_code).'" width="100%" height="900" style="border:0" loading="lazy" title="Islands for sale and rent"></iframe>';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Your website can now show our islands')
            ->greeting('Hello '.($this->partner->contact_name ?: ''))
            ->line('Thank you for joining The Unique Island partner websites. Paste this line where you want the islands to appear on '.$this->partner->website.':')
            ->line(self::embedCode($this->partner))
            ->line('Visitors who ask about an island through it are marked as coming from your website. If your developer wants our API instead, reply to this email.')
            ->action('Read the API guide', url('/docs/api'));
    }
}
