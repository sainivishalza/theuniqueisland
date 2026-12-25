<?php

namespace App\Filament\Widgets;

use App\Support\CommissionForecast;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Commission the open deals could bring, weighted by stage, next to what closed deals earned this year. Admins only. */
class CommissionForecastWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Commission forecast (US dollars)';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    protected function getStats(): array
    {
        $summary = CommissionForecast::summary();
        $money = fn (float $amount) => '$'.number_format($amount);
        $stages = collect($summary['by_stage'])->filter(fn ($s) => $s['count'] > 0)->map(fn ($s, $stage) => ucfirst($stage).' '.$s['count'])->implode(', ');

        return [
            Stat::make('Expected from open deals', $money($summary['expected']))->description('Weighted by stage: '.($stages ?: 'no open deals')),
            Stat::make('If every open deal closes', $money($summary['possible']))->description($summary['deals'].' open deals'),
            Stat::make('Earned this year', $money($summary['earned']))->description('Closed deals with a final price')->color('success'),
            Stat::make('Received', $money($summary['received']))->description('Closed and paid')->color('success'),
            Stat::make('Waiting to be paid', $money($summary['waiting']))->description('Closed, no payment date yet')->color($summary['waiting'] > 0 ? 'warning' : 'gray'),
            Stat::make('Stuck deals', (string) $summary['stuck'])->description('Open, no change for 30 days')->color($summary['stuck'] > 0 ? 'danger' : 'gray'),
        ];
    }
}
