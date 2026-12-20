<?php

namespace App\Actions\Mail;

use App\Models\Host;
use App\Models\MailMessage;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Sending to, and filing mail from, brokers. A message is tied to a broker by the address on their account. */
class BrokerMail
{
    public function hostFor(string $email): ?Host
    {
        return Host::whereIn('user_id', User::whereRaw('lower(email) = ?', [Str::lower($email)])->select('id'))->first();
    }

    /** The broker's listings, one per line, to paste under a message. */
    public function listingLines(Host $host): string
    {
        return $host->islands()->orderBy('country_code')->get()
            ->map(fn ($i) => '- '.$i->getTranslation('title', 'en').': '.($i->status === 'live' ? route('islands.show', $i->slug) : 'not published yet'))->implode("\n");
    }

    /** Puts the broker's and the sender's names into {name}, {company} and {sender}. */
    public function personalise(string $text, ?Host $host, string $sender): string
    {
        return strtr($text, ['{name}' => $host?->user?->name ?? 'there', '{company}' => $host?->display_name ?? 'your company', '{sender}' => $sender]);
    }

    public function send(string $to, string $subject, string $body): MailMessage
    {
        Mail::raw($body, fn ($message) => $message->to($to)->subject($subject));

        return MailMessage::create([
            'host_id' => $this->hostFor($to)?->id, 'direction' => 'out', 'email' => Str::lower($to), 'subject' => Str::limit($subject, 250, ''),
            'body' => $body, 'read_at' => now(), 'sent_at' => now(),
        ]);
    }

    /** Files one received message. The same message is never filed twice. */
    public function receive(string $messageId, string $from, ?string $name, string $subject, string $body, CarbonInterface $date): ?MailMessage
    {
        $messageId = Str::limit($messageId, 190, '');
        if ($messageId === '' || MailMessage::where('message_id', $messageId)->exists()) {
            return null;
        }

        return MailMessage::create([
            'host_id' => $this->hostFor($from)?->id, 'direction' => 'in', 'email' => Str::limit(Str::lower($from), 158, ''), 'name' => Str::limit((string) $name, 158, ''),
            'subject' => Str::limit($subject, 250, ''), 'body' => Str::limit($body, 20000, ''), 'message_id' => $messageId, 'sent_at' => $date,
        ]);
    }
}
