<?php

namespace App\Filament\Resources\Activities\Pages;

use App\Exports\ArrayExport;
use App\Filament\Resources\Activities\ActivityResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;

class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export last 90 days (CSV)')->icon('heroicon-o-arrow-down-tray')->action(function () {
                $rows = Activity::query()->with('causer')->where('created_at', '>=', now()->subDays(90))->latest()->limit(20000)->get()->map(fn (Activity $a) => [
                    $a->created_at->toDateTimeString(), $a->causer?->email ?? 'system', $a->event ?? '', class_basename((string) $a->subject_type).' #'.$a->subject_id, $a->description,
                    json_encode($a->properties, JSON_UNESCAPED_UNICODE),
                ])->all();

                return Excel::download(new ArrayExport(['when', 'who', 'event', 'record', 'description', 'changes'], $rows), 'audit-'.now()->format('Ymd').'.csv', ExcelWriter::CSV);
            }),
        ];
    }
}
