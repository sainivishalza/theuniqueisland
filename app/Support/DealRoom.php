<?php

namespace App\Support;

use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Who may read and write in a deal's private chat, and as whom.
 *
 * Only the people in the deal: the buyer (a verified account with the deal's email), the host or broker who listed the island,
 * the partner firm the owner put on the deal, and our team. Nobody else can open the chat, and the chat never shows anyone's
 * email address or phone number.
 */
class DealRoom
{
    /** The part this person plays in the deal, or null when they are not in it. */
    public static function roleFor(User $user, Deal $deal): ?string
    {
        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            return 'admin';
        }
        $deal->loadMissing(['host', 'island.host', 'provider']);
        $host = $deal->host ?? $deal->island?->host;
        if ($host && $host->user_id === $user->id && $host->status === 'approved') {
            return 'host';
        }
        if ($deal->provider && $deal->provider->user_id === $user->id && $deal->provider->is_published && $user->hasRole('partner')) {
            return 'partner';
        }
        if ($deal->buyer_email && $user->email_verified_at && Str::lower($user->email) === Str::lower($deal->buyer_email)) {
            return 'buyer';
        }

        return null;
    }

    /** The open and closed deals this person is in (our team sees every deal in Admin instead). */
    public static function dealsFor(User $user): Builder
    {
        $hostId = $user->host?->status === 'approved' ? $user->host->id : null;
        $providerId = $user->hasRole('partner') ? $user->provider()->where('is_published', true)->value('id') : null;

        return Deal::query()->where(function (Builder $q) use ($user, $hostId, $providerId) {
            $q->whereRaw('1 = 0');
            if ($user->email_verified_at) {
                $q->orWhereRaw('lower(buyer_email) = ?', [Str::lower($user->email)]);
            }
            if ($hostId) {
                $q->orWhere('host_id', $hostId)->orWhereHas('island', fn (Builder $i) => $i->where('host_id', $hostId));
            }
            if ($providerId) {
                $q->orWhere('provider_id', $providerId);
            }
        });
    }

    /** The name shown beside a message: never an email address. */
    public static function nameFor(DealMessage $message, Deal $deal): string
    {
        return match ($message->role) {
            'buyer' => Str::before(trim((string) $deal->buyer_name), ' ') ?: DealMessage::ROLES['buyer'],
            'host' => ($deal->host ?? $deal->island?->host)?->display_name ?: DealMessage::ROLES['host'],
            'partner' => $deal->provider?->name ?: DealMessage::ROLES['partner'],
            default => DealMessage::ROLES['admin'],
        };
    }

    /**
     * Everyone in the deal except our team, by role.
     *
     * @return array<string, User>
     */
    public static function members(Deal $deal): array
    {
        $deal->loadMissing(['host.user', 'island.host.user', 'provider.user']);
        $members = [];
        if ($buyer = $deal->buyer_email ? User::whereRaw('lower(email) = ?', [Str::lower($deal->buyer_email)])->whereNotNull('email_verified_at')->first() : null) {
            $members['buyer'] = $buyer;
        }
        if ($host = ($deal->host ?? $deal->island?->host)) {
            if ($host->status === 'approved' && $host->user) {
                $members['host'] = $host->user;
            }
        }
        if ($deal->provider?->is_published && $deal->provider->user?->hasRole('partner')) {
            $members['partner'] = $deal->provider->user;
        }

        return $members;
    }
}
