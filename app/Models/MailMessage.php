<?php

namespace App\Models;

use App\Settings\SiteSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** One email between the site and a broker or anyone who wrote to the site's address. Text only: nothing from outside is ever rendered as a page. */
class MailMessage extends Model
{
    protected $fillable = ['host_id', 'direction', 'email', 'name', 'subject', 'body', 'message_id', 'read_at', 'sent_at', 'attachments', 'is_spam'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime', 'sent_at' => 'datetime', 'attachments' => 'array', 'is_spam' => 'boolean'];
    }

    /** Keeps Admin, Inbox in step: each person's email conversation shows their newest mail and how much of it is unread. */
    protected static function booted(): void
    {
        static::saved(function (MailMessage $message) {
            if ($message->wasRecentlyCreated || $message->wasChanged(['read_at', 'is_spam', 'direction', 'host_id'])) {
                Conversation::syncEmail($message->email);
            }
        });
        static::deleted(fn (MailMessage $message) => Conversation::syncEmail($message->email));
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
