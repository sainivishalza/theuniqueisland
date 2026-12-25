<?php

namespace App\Http\Controllers\Host;

use App\Actions\Plans\PlanLimits;
use App\Actions\Plans\RequestPlan;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index(Request $request, PlanLimits $limits)
    {
        $host = $request->user()->host;

        return view('host.plan', [
            'host' => $host, 'current' => $limits->planFor($host), 'limit' => $limits->limit($host), 'used' => $limits->used($host),
            'plans' => Plan::where('is_active', true)->where('is_default', false)->orderBy('sort')->orderBy('price')->get(),
            'allFree' => Plan::allFree(),
            'pending' => $host->planRequests()->where('status', 'pending')->with('plan')->first(),
        ]);
    }

    public function request(Request $request, RequestPlan $requestPlan)
    {
        $data = $request->validate(['plan_id' => 'required|integer|exists:plans,id', 'note' => 'nullable|string|max:500']);

        $planRequest = $requestPlan($request->user()->host, Plan::findOrFail($data['plan_id']), $data['note'] ?? null);

        if ($planRequest->status === 'activated') {
            return back()->with('status', __('Done. You are now on the :plan plan, free of charge.', ['plan' => $planRequest->plan->name]));
        }

        return back()->with('status', Plan::allFree()
            ? __('Request sent. We will switch on the featured spot for you, free of charge.')
            : __('Request sent. We will email you an invoice, and activate the plan when it is paid.'));
    }
}
