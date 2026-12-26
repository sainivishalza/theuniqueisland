<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An island broker or law firm found on the web, and where our invitation to them stands. */
class OutreachLead extends Model
{
    public const KINDS = ['broker' => 'Island broker', 'lawyer' => 'Law firm'];

    public const STATUSES = [
        'found' => 'Found, not written to', 'no_email' => 'No public business address', 'not_island' => 'Not an island broker, skipped', 'contacted' => 'Written to, no reply yet',
        'replied' => 'Replied', 'interested' => 'Interested', 'declined' => 'Said no thanks', 'bounced' => 'Address bounced', 'joined' => 'Joined',
    ];

    protected $fillable = ['kind', 'name', 'domain', 'website', 'email', 'email_page', 'country_code', 'services', 'listings', 'score', 'status', 'found_by', 'contacted_at', 'followed_up_at', 'replied_at', 'provider_id', 'host_id', 'notes'];

    /** @return array<string, array<int, array{name: string, written: int, replied: int}>> which countries and searches get answers */
    public static function replyReport(): array
    {
        $written = self::whereNotNull('contacted_at')->get(['country_code', 'found_by', 'replied_at']);

        return collect(['By country' => 'country_code', 'By search' => 'found_by'])->map(fn (string $field) => $written->groupBy(fn (self $lead) => $lead->{$field} ?: 'not known')
            ->map(fn ($group, $name) => ['name' => (string) $name, 'written' => $group->count(), 'replied' => $group->whereNotNull('replied_at')->count()])
            ->sortByDesc('replied')->take(20)->values()->all())->all();
    }

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'services' => 'array', 'listings' => 'array', 'contacted_at' => 'datetime', 'followed_up_at' => 'datetime', 'replied_at' => 'datetime'];
    }

    /** A message from a firm we invited, or one that quotes our invitation: it is an answer we asked for, so it is never filed as junk. */
    public static function answersUs(string $from, string $text = ''): bool
    {
        $from = strtolower($from);
        $domain = substr((string) strrchr($from, '@'), 1);

        return ($domain !== '' && self::whereNotNull('contacted_at')->where(fn ($q) => $q->where('email', $from)->orWhere('domain', $domain))->exists())
            || str_contains($text, url('/outreach/no-thanks/'));
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    public function scopeReadyToInvite(Builder $query): Builder
    {
        return $query->where('status', 'found')->whereNotNull('email');
    }

    /** Firms that handle both property transfer and immigration come first, then those with the most of the three services. */
    public static function lawyerScore(array $services): int
    {
        $services = array_values(array_intersect(array_keys(Provider::SERVICES), $services));

        return count($services) + (in_array('property', $services, true) && in_array('immigration', $services, true) ? 3 : 0);
    }

    /** Keeps the firm's row in the lawyer directory in step with our invitation, so the directory shows who answered. */
    public function syncProvider(string $inviteStatus): void
    {
        if ($this->kind !== 'lawyer') {
            return;
        }
        $provider = $this->provider ?? Provider::create([
            'kind' => 'lawyer', 'name' => $this->name, 'country_code' => $this->country_code, 'email' => $this->email, 'contact' => (string) $this->email, 'source_url' => $this->website,
            'services' => $this->services ?: null, 'invite_status' => 'sent', 'is_published' => false,
        ]);
        if ($provider->invite_status !== 'agreed') {
            $provider->update(['invite_status' => $inviteStatus]);
        }
        if ($this->provider_id !== $provider->id) {
            $this->update(['provider_id' => $provider->id]);
        }
    }
}
