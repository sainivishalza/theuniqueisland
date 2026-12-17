<?php

namespace App\Actions\Plans;

use App\Models\Host;
use App\Models\Plan;
use App\Models\PlanRequest;
use App\Notifications\PlanRequested;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** A host asks for a paid plan. No payment happens here: the team invoices them and activates the plan. One open request per host. */
class RequestPlan
{
    public function __construct(private PlanLimits $limits, private SiteSettings $site) {}

    public function __invoke(Host $host, Plan $plan, ?string $note = null): PlanRequest
    {
        if (! $plan->is_active || $plan->is_default) {
            throw ValidationException::withMessages(['plan' => 'That plan cannot be requested.']);
        }

        if ($this->limits->planFor($host)->id === $plan->id) {
            throw ValidationException::withMessages(['plan' => 'You are already on that plan.']);
        }

        $request = PlanRequest::updateOrCreate(['host_id' => $host->id, 'status' => 'pending'], ['plan_id' => $plan->id, 'note' => $note ? trim($note) : null]);

        if ($this->site->contact_email) {
            Notification::route('mail', $this->site->contact_email)->notify(new PlanRequested($request));
        }

        return $request;
    }
}
