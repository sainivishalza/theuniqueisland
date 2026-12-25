<?php

namespace App\Actions\Plans;

use App\Models\Host;
use App\Models\Plan;

/**
 * What a host's plan allows right now.
 *
 * Interface: `planFor(host) -> Plan`, `limit(host) -> ?int`, `used(host) -> int`, `remaining(host) -> ?int`, `assertCanAdd(host, count = 1)`.
 * A plan whose end date has passed counts as the default plan (the expiry command also moves the host back). Islands that are rejected, sold or expired do not count.
 * While every plan is free (Admin, System, Panels) there is no limit and no plan ends.
 * The limit only blocks ADDING islands: nobody's live listing is switched off because a plan ended.
 */
class PlanLimits
{
    public function planFor(Host $host): Plan
    {
        $plan = $host->currentPlan;

        if (! $plan || (! Plan::allFree() && $host->plan_ends_at && $host->plan_ends_at->isPast())) {
            return Plan::default();
        }

        return $plan;
    }

    public function limit(Host $host): ?int
    {
        if (Plan::allFree()) {
            return null;
        }

        return $this->planFor($host)->max_islands;
    }

    public function used(Host $host): int
    {
        return $host->islands()->whereNotIn('status', ['rejected', 'sold', 'expired'])->count();
    }

    public function remaining(Host $host): ?int
    {
        $limit = $this->limit($host);

        return $limit === null ? null : max(0, $limit - $this->used($host));
    }

    public function assertCanAdd(Host $host, int $count = 1): void
    {
        $remaining = $this->remaining($host);

        if ($remaining !== null && $count > $remaining) {
            throw new PlanLimitReached("Your {$this->planFor($host)->name} plan allows ".$this->limit($host).' islands and you have '.$this->used($host).'. Choose a bigger plan to add more.');
        }
    }
}
