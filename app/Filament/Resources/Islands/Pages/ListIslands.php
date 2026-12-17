<?php

namespace App\Filament\Resources\Islands\Pages;

use App\Exports\ArrayExport;
use App\Exports\IslandsExport;
use App\Filament\Resources\Islands\IslandResource;
use App\Models\Host;
use App\Support\IslandImporter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class ListIslands extends ListRecords
{
    protected static string $resource = IslandResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('import')->label('Import CSV / Excel')->icon('heroicon-o-arrow-up-tray')
                    ->modalDescription('Rows are imported as DRAFTS. Duplicates (same title and country, or same country and place within about 1 km) are skipped. Tick "Check only" first to get a report without importing.')
                    ->schema([
                        FileUpload::make('file')->label('File (.csv or .xlsx)')->disk('local')->directory('imports')->required()->maxSize(5120)
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']),
                        Toggle::make('dry_run')->label('Check only (do not import)')->default(true),
                        Select::make('host_id')->label('Assign to host (optional)')->options(fn () => Host::pluck('display_name', 'id'))->searchable(),
                    ])
                    ->action(function (array $data) {
                        $path = Storage::disk('local')->path($data['file']);

                        try {
                            $result = app(IslandImporter::class)->run($path, (bool) $data['dry_run'], $data['host_id'] ?? null);
                        } catch (\Throwable $e) {
                            Notification::make()->title('Could not read the file')->body($e->getMessage())->danger()->send();

                            return;
                        } finally {
                            Storage::disk('local')->delete($data['file']);
                        }

                        $name = 'island-import-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.csv';
                        Storage::disk('local')->put("imports/reports/{$name}", IslandImporter::reportCsv($result['rows']));
                        $s = $result['summary'];

                        Notification::make()
                            ->title($data['dry_run'] ? 'Check finished (nothing imported)' : 'Import finished')
                            ->body("Created {$s['created']}, valid {$s['valid']}, duplicates {$s['duplicate']}, errors {$s['error']}.")
                            ->color($s['error'] ? 'warning' : 'success')->persistent()
                            ->actions([Action::make('report')->label('Download report')->url(URL::temporarySignedRoute('admin.import-report', now()->addHour(), ['file' => $name]), shouldOpenInNewTab: true)])
                            ->send();
                    }),
                Action::make('template')->label('Download CSV template')->icon('heroicon-o-document-arrow-down')
                    ->action(fn () => Excel::download(new ArrayExport(IslandImporter::COLUMNS, IslandImporter::EXAMPLES), 'islands-template.csv', ExcelWriter::CSV)),
                Action::make('export_xlsx')->label('Export all (Excel)')->icon('heroicon-o-table-cells')
                    ->action(fn () => Excel::download(new IslandsExport, 'islands-'.now()->format('Ymd').'.xlsx')),
                Action::make('export_csv')->label('Export all (CSV)')->icon('heroicon-o-document-text')
                    ->action(fn () => Excel::download(new IslandsExport, 'islands-'.now()->format('Ymd').'.csv', ExcelWriter::CSV)),
            ])->label('Import / export')->icon('heroicon-o-arrows-up-down')->button()
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false), // bulk data in and out is admin-only
            CreateAction::make(),
        ];
    }
}
