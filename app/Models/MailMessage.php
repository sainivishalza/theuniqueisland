<?php

namespace App\Models;

use App\Settings\SiteSettings;
use App\Support\MailText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** One email between the site and a broker or anyone who wrote to the site's address. Text only: nothing from outside is ever rendered as a page. */
class MailMessage extends Model
{
    protected $fillable = ['host_id', 'direction', 'email', 'name', 'subject', 'body', 'message_id', 'read_at', 'sent_at', 'attachments', 'is_spam', 'auto'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'sent_at' => 'datetime', 'attachments' => 'array', 'is_spam' => 'boolean', 'auto' => 'boolean'];
    }

    /** Keeps Admin, Inbox in step: each person's email conversation shows their newest mail and how much of it is unread. */
    protected static function booted(): void
    {
        static::saving(function (MailMessage $message) {
            if (! $message->person || $message->isDirty(['email', 'body'])) {
                $message->person = self::personOf($message);
            }
            if ($message->isDirty('subject')) {
                $message->topic = self::topicOf((string) $message->subject);
            }
        });
        static::saved(function (MailMessage $message) {
            // An automatic email alone does not open a conversation in Admin, Inbox.
            if ($message->auto && ! Conversation::where('channel', 'email')->where('contact_key', $message->email)->exists()) {
                return;
            }
            if ($message->wasRecentlyCreated || $message->wasChanged(['read_at', 'is_spam', 'direction', 'host_id'])) {
                Conversation::syncEmail($message->email);
            }
        });
        static::deleted(fn (MailMessage $message) => Conversation::syncEmail($message->email));
    }

    /** The address this email is with. For our own enquiry notices that is the person who enquired, not the site. */
    public static function personOf(MailMessage $message): string
    {
        return Str::limit(Str::lower(MailText::correspondent($message)['email']), 160, '');
    }

    /** The subject without "Re:", "Fwd:" and automatic-reply prefixes: what keeps a chat together. */
    public static function topicOf(string $subject): string
    {
        $topic = (string) preg_replace('/^(\s*(re|fwd?|aw|sv|antw|automatic reply|auto[- ]?reply|auto|out of office)\s*(\[\d+\])?\s*:)+/i', '', $subject);

        return Str::limit(Str::lower(Str::squish($topic)), 160, '');
    }

    /** The emails of this chat: the same person and the same subject, junk included. */
    public function inSameChat(): Builder
    {
        return self::query()->where('person', $this->person)->where('topic', $this->topic);
    }

    /** Emails of the same chat as the row of the outer query. */
    public static function sameChatAsRow(string $alias): Builder
    {
        return self::query()->from('mail_messages as '.$alias)->whereColumn($alias.'.person', 'mail_messages.person')->whereColumn($alias.'.topic', 'mail_messages.topic');
    }

    /** Only the newest email of each chat: one row per person and subject. */
    public function scopeNewestPerChat($query)
    {
        return $query->whereNotExists(self::sameChatAsRow('later')
            ->where(fn ($q) => $q->whereColumn('later.sent_at', '>', 'mail_messages.sent_at')
                ->orWhere(fn ($q) => $q->whereColumn('later.sent_at', 'mail_messages.sent_at')->whereColumn('later.id', '>', 'mail_messages.id'))));
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    /** The addresses our own site sends notices from (weekly check, backup check, call-back requests). */
    public static function siteAddresses(): array
    {
        return array_values(array_unique(array_filter(array_map('strtolower', [config('mail.from.address'), app(SiteSettings::class)->contact_email]))));
    }

    /** Notices the site mailed to its own inbox, as opposed to mail from people. */
    public function scopeFromSite($query)
    {
        return $query->where('direction', 'in')->whereIn(DB::raw('lower(email)'), self::siteAddresses());
    }

    public function scopeNotFromSite($query)
    {
        return $query->where(fn ($q) => $q->where('direction', '!=', 'in')->orWhereNotIn(DB::raw('lower(email)'), self::siteAddresses()));
    }
}
