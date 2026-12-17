<?php

namespace App\Actions\Islands;

use App\Models\Island;

/**
 * Every allowed change of an island's status, in one place.
 *
 * Interface:
 *   host($island, 'pause'|'resume'|'sold')   what the owner may do to a published listing
 *   approve($island) / reject($island)       what an admin may do to a listing waiting for review
 * Anything else throws IllegalStatusChange. Used by the host dashboard, the host API, the admin table (row and bulk) and the admin API,
 * so a listing can never reach "live" except by an admin approving a pending one.
 */
class ChangeIslandStatus
{
    private const HOST_RULES = [
        'pause' => [['live'], 'paused'],
        'resume' => [['paused'], 'live'],
        'sold' => [['live', 'paused'], 'sold'],
    ];

    public function host(Island $island, string $action): Island
    {
        [$from, $to] = self::HOST_RULES[$action] ?? throw new IllegalStatusChange("Unknown action \"{$action}\".");

        if (! in_array($island->status, $from, true)) {
            throw new IllegalStatusChange("A {$island->status} listing cannot be changed with \"{$action}\".");
        }

        $island->update(['status' => $to]);

        return $island;
    }

    public function approve(Island $island): Island
    {
        $this->requirePending($island, 'approved');
        $island->update(['status' => 'live', 'published_at' => now()]);

        return $island;
    }

    public function reject(Island $island): Island
    {
        $this->requirePending($island, 'rejected');
        $island->update(['status' => 'rejected']);

        return $island;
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
