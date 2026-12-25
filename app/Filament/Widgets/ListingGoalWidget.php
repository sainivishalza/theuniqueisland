<?php

namespace App\Filament\Widgets;

use App\Models\AgentDraft;
use App\Support\Agent\Outreach;
use App\Support\ListingGoal;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Progress towards 1,000 live listings, and what is waiting for the owner in the outreach pipeline. */
class ListingGoalWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected ?string $heading = 'Goal: 1,000 islands';

    protected function getStats(): array
    {
        $pipeline = ListingGoal::pipeline();
        $regions = collect(ListingGoal::byRegion())->map(fn (int $n, string $region) => "{$region}: {$n}")->implode(' · ');
        $waiting = AgentDraft::whereIn('source_type', Outreach::TYPES)->where('status', 'draft')->count();

        return [
            Stat::make('Live listings', number_format(ListingGoal::live()).' of '.number_format(ListingGoal::TARGET))
                ->description(ListingGoal::percent().'% of the goal'.($regions ? ' · '.$regions : ''))->color('success'),
            Stat::make('Countries with listings', (string) count(ListingGoal::byCountry(300)))->description(collect(ListingGoal::byCountry(6))->map(fn (int $n, string $code) => $code.' '.$n)->implode(', ') ?: 'No live listings yet'),
            Stat::make('Owners and brokers', number_format($pipeline['Found']).' found')
                ->description("{$pipeline['Contacted']} contacted · {$pipeline['Replied']} replied · {$pipeline['Listing started']} listings started · {$pipeline['Declined']} declined"),
            Stat::make('Invitations to check', $waiting)->description('Sent today: '.Outreach::sentToday().' of '.Outreach::cap().' · Open AI agent')
                ->color($waiting ? 'warning' : 'gray'),
        ];
    }
}
