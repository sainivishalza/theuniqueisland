<?php

namespace App\Actions\Mail;

use App\Models\Host;
use App\Models\MailMessage;
use App\Models\OutreachLead;
use App\Models\OutreachSuppression;
use App\Models\ScrapeQueue;
use App\Models\Task;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\EnquiryScreening;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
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

    /** A private page for this broker, good for 60 days. Opening it changes nothing; only its buttons do. */
    public function link(Host $host, string $route = 'broker.page'): string
    {
        return URL::temporarySignedRoute($route, now()->addDays(60), ['host' => $host->id]);
    }

    public function template(string $use): ?array
    {
        return collect(app(SiteSettings::class)->mail_templates)->firstWhere('use', $use);
    }

    /** Sends one template to one broker. Refuses (false) while a [blank] is still to be filled in. */
    public function sendTemplate(Host $host, array $template, string $sender = 'The Unique Island'): bool
    {
        // The same email written in the broker's language, when there is one.
        if (($key = $template['key'] ?? null) && $host->language !== 'en') {
            $template = collect(app(SiteSettings::class)->mail_templates)->first(fn (array $t) => ($t['key'] ?? null) === $key && ($t['language'] ?? null) === $host->language) ?? $template;
        }
        $email = $host->user?->email;
        if (! $email || $host->email_bounced_at || preg_match('/\[[^\]\n]{2,40}\]/', $template['subject'].$template['body'])) {
            return false;
        }
        $body = $this->personalise($template['body'], $host, $sender);
        if ($template['with_islands'] ?? false) {
            $body .= "\n\nYour listings on our site:\n".$this->listingLines($host);
        }
        $this->send($email, $this->personalise($template['subject'], $host, $sender), $body);

        return true;
    }

    /** Puts the broker's and the sender's names into {name}, {company} and {sender}. */
    public function personalise(string $text, ?Host $host, string $sender): string
    {
        return strtr($text, ['{permission_link}' => $host ? $this->link($host) : url('/'), '{name}' => $host?->user?->name ?? 'there', '{company}' => $host?->display_name ?? 'your company', '{sender}' => $sender]);
    }

    /** Keeps a message to be sent at a later time. */
    public function schedule(string $to, string $subject, string $body, CarbonInterface $at, array $files = []): MailMessage
    {
        return MailMessage::create(['host_id' => $this->hostFor($to)?->id, 'direction' => 'due', 'email' => Str::lower($to), 'subject' => Str::limit($subject, 250, ''), 'body' => $body, 'attachments' => $files ?: null, 'read_at' => now(), 'sent_at' => $at]);
    }

    /** Sends whatever has fallen due. A message that fails is tried again on the next run. */
    public function sendDue(): int
    {
        $sent = 0;
        foreach (MailMessage::where('direction', 'due')->where('sent_at', '<=', now())->orderBy('sent_at')->limit(20)->get() as $message) {
            try {
                $this->deliver($message->email, $message->subject, $message->body, $message->attachments ?? []);
                $message->update(['direction' => 'out', 'sent_at' => now()]);
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $sent;
    }

    private function deliver(string $to, string $subject, string $body, array $files): void
    {
        Mail::raw($body, function ($message) use ($to, $subject, $files) {
            $message->to($to)->subject($subject);
            foreach ($files as $file) {
                $message->attach(Storage::disk('local')->path($file['path']), ['as' => $file['name']]);
            }
        });
    }

    /** @param  array<int, array{path: string, name: string}>  $files  stored on the private disk */
    public function send(string $to, string $subject, string $body, array $files = []): MailMessage
    {
        $this->deliver($to, $subject, $body, $files);
        $host = $this->hostFor($to);
        $host?->update(['contacted_at' => now(), 'permission_status' => $host->permission_status === 'not_contacted' ? 'sent' : $host->permission_status]);

        return MailMessage::create([
            'host_id' => $host?->id, 'attachments' => $files ?: null, 'direction' => 'out', 'email' => Str::lower($to), 'subject' => Str::limit($subject, 250, ''),
            'body' => $body, 'read_at' => now(), 'sent_at' => now(),
        ]);
    }

    /** Files one received message. The same message is never filed twice. */
    public function receive(string $messageId, string $from, ?string $name, string $subject, string $body, CarbonInterface $date, array $files = []): ?MailMessage
    {
        $messageId = Str::limit($messageId, 190, '');
        if ($messageId === '' || MailMessage::where('message_id', $messageId)->exists()) {
            return null;
        }

        if (preg_match('/^(mailer-daemon|postmaster)@/i', $from)) {
            preg_match_all('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', $body, $found);
            foreach (array_unique($found[0]) as $address) {
                $this->hostFor($address)?->update(['email_bounced_at' => now()]);
                if (OutreachLead::where('email', Str::lower($address))->whereIn('status', ['found', 'contacted'])->update(['status' => 'bounced'])) {
                    OutreachSuppression::addEmail($address, 'bounced');
                }
            }
        }
        $this->leadAnswered($from, $subject.' '.$body);
        $host = $this->hostFor($from);
        $host?->email_bounced_at && $host->update(['email_bounced_at' => null]);
        if ($host?->permission_status === 'sent') {
            $host->update(['permission_status' => 'replied']);
        }

        // Password reset and signed links act as their owner, so a copy of our own mail never keeps them.
        if (strcasecmp($from, (string) config('mail.from.address')) === 0) {
            $body = (string) preg_replace('~https?://[^\s<>()"\']*(signature=|/reset-password/)[^\s<>()"\']*~', '[private link]', $body);
        }

        return MailMessage::create([
            'host_id' => $host?->id, 'attachments' => $files ?: null, 'direction' => 'in', 'email' => Str::limit(Str::lower($from), 158, ''), 'name' => Str::limit((string) $name, 158, ''),
            'subject' => Str::limit($subject, 250, ''), 'body' => Str::limit($body, 20000, ''), 'message_id' => $messageId, 'sent_at' => $date,
            // A sender already marked as junk stays junk; a stranger's message with several scam signs starts there. A firm answering our invitation never does.
            'is_spam' => strcasecmp($from, (string) config('mail.from.address')) !== 0 && ! OutreachLead::answersUs($from, $body) && (MailMessage::where('email', Str::lower($from))->where('is_spam', true)->exists()
                || (! $host && config('agent.spam_filter', true) && app(EnquiryScreening::class)->flagged($subject.' '.$body))),
        ]);
    }

    /** A firm the finder wrote to answered: it gets no follow-up, and a no thanks means it is never written to again. */
    private function leadAnswered(string $from, string $text): void
    {
        $from = Str::lower($from);
        $lead = OutreachLead::where('status', 'contacted')->where(fn ($q) => $q->where('email', $from)->orWhere('domain', Str::after($from, '@')))->first();
        if (! $lead) {
            return;
        }
        if (preg_match('/\b(unsubscribe|remove me|not interested|no thanks|no, thank you|stop (emailing|contacting|sending)|do not (contact|email)|don\'t (contact|email))\b/i', $text)) {
            $lead->update(['status' => 'declined', 'replied_at' => now()]);
            OutreachSuppression::addEmail($lead->email, 'declined');
            OutreachSuppression::addDomain($lead->domain, 'declined');
            $lead->syncProvider('declined');

            return;
        }
        $lead->update(['status' => 'replied', 'replied_at' => now()]);
        $lead->syncProvider('replied');
        // Their island names wait in the lead queue, facts only: staff turn them into listings once the broker agrees.
        if ($lead->kind === 'broker' && $lead->listings) {
            foreach ($lead->listings as $title) {
                ScrapeQueue::firstOrCreate(['source_url' => Str::limit($lead->website.'#'.Str::slug($title), 250, '')], ['source' => $lead->domain, 'status' => 'new', 'facts' => ['title' => $title, 'country' => (string) $lead->country_code]]);
            }
            Task::firstOrCreate(['done_at' => null, 'title' => Str::limit($lead->name.' replied: start their listings', 200, '')], ['due_on' => today()]);
        }
    }
}
