<?php

namespace App\Actions\Plans;

use App\Models\Host;
use App\Models\Plan;
use App\Models\PlanRequest;
use App\Notifications\PlanRequested;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * A host asks for a plan. No payment ever happens here. One open request per host.
 * While every plan is free, a plan without the featured spot starts at once; a featured one waits for the team to switch it on, at no cost.
 * Otherwise the team invoices them outside the site and activates the plan.
 */
class RequestPlan
{
    public function __construct(private PlanLimits $limits, private SiteSettings $site, private ActivatePlan $activate) {}

    public function __invoke(Host $host, Plan $plan, ?string $note = null): PlanRequest
    {
        if (! $plan->is_active || $plan->is_default) {
            throw ValidationException::withMessages(['plan' => 'That plan cannot be requested.']);
        }

        if ($this->limits->planFor($host)->id === $plan->id) {
            throw ValidationException::withMessages(['plan' => 'You are already on that plan.']);
        }

        if (Plan::allFree() && ! $plan->featured) {
            $request = PlanRequest::create(['host_id' => $host->id, 'plan_id' => $plan->id, 'note' => $note ? trim($note) : null]);
            ($this->activate)($host, $plan, null, $request);

            return $request->fresh();
        }

        $request = PlanRequest::updateOrCreate(['host_id' => $host->id, 'status' => 'pending'], ['plan_id' => $plan->id, 'note' => $note ? trim($note) : null]);

        if ($this->site->contact_email) {
            Notification::route('mail', $this->site->contact_email)->notify(new PlanRequested($request));
        }

        return $request;
    }
}
