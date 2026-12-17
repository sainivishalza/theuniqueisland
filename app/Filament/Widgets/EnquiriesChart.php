<?php

namespace App\Filament\Widgets;

use App\Models\Enquiry;
use Filament\Widgets\ChartWidget;

class EnquiriesChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Enquiries per day (last 30 days)';

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $perDay = Enquiry::where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('date(created_at) as day, count(*) as total')->groupBy('day')->pluck('total', 'day');

        $days = collect(range(29, 0))->map(fn (int $ago) => now()->subDays($ago)->toDateString());

        return [
            'datasets' => [['label' => 'Enquiries', 'data' => $days->map(fn ($d) => (int) ($perDay[$d] ?? 0))->all(), 'borderColor' => '#1AA6B7', 'tension' => 0.3]],
            'labels' => $days->map(fn ($d) => date('j M', strtotime($d)))->all(),
        ];
    }
}
