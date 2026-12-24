<?php

namespace App\Support;

use App\Models\Island;
use App\Models\MailMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Makes a stored plain-text email readable in the admin, and works out who and what a reply is about. */
class MailText
{
    /** The message without mail-template leftovers and runs of empty lines. */
    public static function clean(string $body): string
    {
        $body = preg_replace(['/^\s*The Unique Island: https?:\S+\s*$/m', '/^\s*©.*All rights reserved\.\s*$/m', '/^\s*#+\s*/m', '/\*\*/', '/^[ \t]+/m'], '', str_replace("\r", '', $body));

        return trim((string) preg_replace('/\n{3,}/', "\n\n", (string) $body));
    }

    /** Escaped first, then web addresses become links: nothing from outside is rendered as a page. */
    public static function html(string $body): string
    {
        // A very long address is shortened on screen; the link itself stays whole.
        return (string) preg_replace_callback('~(https?://[^\s<>"\']+[^\s<>"\'.,;:)])~', fn (array $m) => '<a href="'.$m[1].'" target="_blank" rel="noopener noreferrer nofollow" style="text-decoration:underline">'.Str::limit($m[1], 70).'</a>', e(self::clean($body)));
    }

    /** The listing named in the subject or the text: the longest matching name wins. */
    public static function island(MailMessage $message): ?Island
    {
        $text = Str::lower($message->subject."\n".$message->body);

        return Island::with('media')->get()->filter(fn (Island $i) => mb_strlen($i->getTranslation('title', 'en')) > 4 && str_contains($text, Str::lower($i->getTranslation('title', 'en'))))
            ->sortByDesc(fn (Island $i) => mb_strlen($i->getTranslation('title', 'en')))->first();
    }

    /** A WhatsApp link to the buyer's number, when the message carries one with its country code. */
    public static function whatsapp(MailMessage $message, string $text = ''): ?string
    {
        if (! preg_match('/From:\**\s*[^(]+\([^,()]+,\s*(\+?[\d\s().-]{9,20})\)/', $message->body, $found)) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $found[1]);
        if (! str_starts_with(trim($found[1]), '+') && strlen($digits) < 11) {
            return null; // no country code: not safe to guess
        }
        $island = self::island($message);
        $text = $text ?: 'Hello '.(self::correspondent($message)['name'] ?: '').', thank you for your enquiry'.($island ? ' about '.$island->getTranslation('title', 'en').".\n".route('islands.show', $island->slug) : '.');

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }

    /** Other messages to or from the same person, newest first. */
    public static function conversation(MailMessage $message): Collection
    {
        $email = self::correspondent($message)['email'];

        return MailMessage::where('id', '!=', $message->id)->where(fn ($q) => $q->where('email', $email)->orWhere(fn ($q) => $q->where('email', config('mail.from.address'))->where('body', 'like', '%('.$email.'%')))
            ->latest('sent_at')->limit(20)->get();
    }

    /**
     * Who a reply should go to. Our own enquiry notices arrive from the site's address: the reply belongs to the person who wrote the enquiry.
     *
     * @return array{email: string, name: ?string}
     */
    public static function correspondent(MailMessage $message): array
    {
        if (strcasecmp($message->email, (string) config('mail.from.address')) === 0 && preg_match('/From:\**\s*(.+?)\s*\(([^,()\s]+@[^,()\s]+)/', $message->body, $found)) {
            return ['email' => Str::lower($found[2]), 'name' => $found[1]];
        }

        return ['email' => $message->email, 'name' => $message->name ?: null];
    }

    /**
     * A reply that already has the greeting, the island with its link and the signature.
     *
     * @return array{to: string, host_id: ?int, subject: string, body: string}
     */
    public static function reply(MailMessage $message, string $sender): array
    {
        $who = self::correspondent($message);
        $island = self::island($message);
        $title = $island?->getTranslation('title', 'en');
        $enquiry = $who['email'] !== $message->email;
        $about = $island ? "\n\n".($enquiry ? "Thank you for your enquiry about {$title}." : "About {$title}:")."\n".route('islands.show', $island->slug) : ($enquiry ? "\n\nThank you for your enquiry." : '');

        return [
            'to' => $who['email'], 'host_id' => $enquiry ? null : $message->host_id,
            'subject' => Str::limit($enquiry ? 'Your enquiry'.($title ? ': '.$title : '') : (str_starts_with($message->subject, 'Re: ') ? $message->subject : 'Re: '.$message->subject), 195, ''),
            'body' => 'Hello '.($who['name'] ?: 'there').','.$about."\n\n\n\nKind regards\n{$sender}\nThe Unique Island\n".url('/'),
        ];
    }
}
