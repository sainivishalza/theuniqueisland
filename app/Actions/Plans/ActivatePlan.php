<?php

namespace App\Actions\Plans;

use App\Models\Host;
use App\Models\Plan;
use App\Models\PlanRequest;
use App\Notifications\PlanActivated;
use Illuminate\Support\Carbon;

/**
 * An admin puts a host on a plan, usually after the host paid by invoice outside the site.
 * Interface: `(host, plan, ?endsAt, ?request) -> Host`. The end date defaults to the plan's length (none for plans that never end).
 * It closes the request it came from and emails the host.
 */
class ActivatePlan
{
    public function __invoke(Host $host, Plan $plan, ?Carbon $endsAt = null, ?PlanRequest $request = null): Host
    {
        $host->forceFill([
            'plan_id' => $plan->id,
            'plan' => $plan->slug, // kept in step for older exports
            'plan_ends_at' => $plan->is_default ? null : ($endsAt ?? (! Plan::allFree() && $plan->period_days > 0 ? now()->addDays($plan->period_days) : null)),
            'plan_warned_at' => null,
        ])->save();

        PlanRequest::where('host_id', $host->id)->where('status', 'pending')->when($request, fn ($q) => $q->whereKey($request->id), fn ($q) => $q->where('plan_id', $plan->id))
            ->update(['status' => 'activated', 'handled_at' => now()]);

        $host->user?->notify(new PlanActivated($host->fresh(), $plan));

        return $host->fresh();
    }
}
