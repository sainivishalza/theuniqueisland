<?php

namespace App\Actions\Islands;

use App\Models\Island;
use Illuminate\Support\Carbon;

/**
 * Every allowed change of an island's status, in one place.
 *
 * Interface:
 *   host($island, 'pause'|'resume'|'sold'|'renew')   what the owner may do to a published listing
 *   approve($island) / reject($island)       what an admin may do to a listing waiting for review
 * Anything else throws IllegalStatusChange. Used by the host dashboard, the host API, the admin table (row and bulk) and the admin API.
 * A listing first goes live only through approve(); the admin edit form no longer has a free Status field, so nothing bypasses it
 * (approve() is also what sets the expiry date). Pausing, resuming, selling and renewing go through host().
 */
class ChangeIslandStatus
{
    private const HOST_RULES = [
        'pause' => [['live'], 'paused'],
        'resume' => [['paused'], 'live'],
        'sold' => [['live', 'paused'], 'sold'],
        'renew' => [['live', 'expired'], 'live'],
    ];

    public function host(Island $island, string $action): Island
    {
        [$from, $to] = self::HOST_RULES[$action] ?? throw new IllegalStatusChange("Unknown action \"{$action}\".");

        if (! in_array($island->status, $from, true)) {
            throw new IllegalStatusChange("A {$island->status} listing cannot be changed with \"{$action}\".");
        }

        if ($action === 'renew' && ! $this->canRenew($island)) {
            throw new IllegalStatusChange('This listing is not close enough to its expiry date to renew yet.');
        }

        if ($action === 'resume' && $island->expires_at?->isPast()) {
            throw new IllegalStatusChange('This listing has passed its expiry date. Renew it instead.');
        }

        $changes = ['status' => $to];
        if ($action === 'renew') {
            $changes += ['expires_at' => $this->newExpiry(), 'expiry_warned_at' => null];
        }
        $island->update($changes);

        return $island;
    }

    public function approve(Island $island): Island
    {
        $this->requirePending($island, 'approved');
        $island->update(['status' => 'live', 'published_at' => now(), 'expires_at' => $this->newExpiry(), 'expiry_warned_at' => null]);

        return $island;
    }

    public function reject(Island $island): Island
    {
        $this->requirePending($island, 'rejected');
        $island->update(['status' => 'rejected']);

        return $island;
    }

    /**
     * The host actions that make sense for this listing right now, as action => label (for menus).
     *
     * @return array<string, string>
     */
    public function hostActionsFor(Island $island): array
    {
        $labels = ['pause' => 'Pause', 'resume' => 'Resume', 'sold' => 'Mark sold', 'renew' => 'Renew'];

        return array_filter($labels, function (string $label, string $action) use ($island) {
            [$from] = self::HOST_RULES[$action];

            return in_array($island->status, $from, true)
                && ($action !== 'renew' || $this->canRenew($island))
                && ($action !== 'resume' || ! $island->expires_at?->isPast());
        }, ARRAY_FILTER_USE_BOTH);
    }

    /** True when the owner can renew: live listings close to their date, and expired ones. */
    public function canRenew(Island $island): bool
    {
        return $island->status === 'expired'
            || ($island->status === 'live' && $island->expires_at !== null && $island->expires_at->lte(now()->addDays((int) config('marketplace.expiry_warning_days') * 2)));
    }

    private function newExpiry(): Carbon
    {
        return now()->addDays((int) config('marketplace.listing_days'));
    }

    public function canModerate(Island $island): bool
    {
        return $island->status === 'pending';
    }

    private function requirePending(Island $island, string $verb): void
    {
        if (! $this->canModerate($island)) {
            throw new IllegalStatusChange("Only pending listings can be {$verb}.");
        }
    }
}
