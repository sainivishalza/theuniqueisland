<?php

namespace App\Filament\Widgets;

use App\Models\Island;
use App\Support\IslandVocab;
use Filament\Widgets\ChartWidget;

class ListingsByStatusChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Listings by status';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = Island::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $statuses = collect(IslandVocab::STATUSES)->filter(fn ($label, $key) => ($counts[$key] ?? 0) > 0);

        return [
            'datasets' => [['data' => $statuses->map(fn ($l, $k) => (int) $counts[$k])->values()->all(), 'backgroundColor' => ['#94A3B8', '#C9A24B', '#1AA6B7', '#64748B', '#0B1D2A', '#B45309', '#B42318']]],
            'labels' => $statuses->values()->all(),
        ];
    }
}
