<?php

namespace App\Console\Commands;

use App\Models\Host;
use App\Models\Plan;
use App\Notifications\PlanEnding;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('plans:expire')]
#[Description('Warn hosts a week before a paid plan ends, and move them back to the default plan when it has ended')]
class ExpirePlans extends Command
{
    public const WARN_DAYS = 7;

    public function handle(): int
    {
        if (Plan::allFree()) {
            $this->info('Every plan is free, so no plan ends.');

            return self::SUCCESS;
        }

        $default = Plan::default();
        $warned = 0;
        $ended = 0;

        Host::whereNotNull('plan_ends_at')->where('plan_ends_at', '<=', now()->addDays(self::WARN_DAYS))->with('currentPlan', 'user')->each(function (Host $host) use ($default, &$warned, &$ended) {
            $name = $host->currentPlan?->name ?? 'paid';

            if ($host->plan_ends_at->isPast()) {
                $host->forceFill(['plan_id' => $default->id, 'plan' => $default->slug, 'plan_ends_at' => null, 'plan_warned_at' => null])->save();
                $host->user?->notify(new PlanEnding($host, $name, true));
                $ended++;
            } elseif (! $host->plan_warned_at) {
                $host->user?->notify(new PlanEnding($host, $name));
                $host->forceFill(['plan_warned_at' => now()])->save();
                $warned++;
            }
        });

        $this->info("Warned: {$warned}, ended: {$ended}");

        return self::SUCCESS;
    }
}
