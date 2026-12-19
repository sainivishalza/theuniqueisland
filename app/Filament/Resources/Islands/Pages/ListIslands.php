<?php

namespace App\Filament\Resources\Islands\Pages;

use App\Actions\Islands\ImportPack;
use App\Exports\ArrayExport;
use App\Exports\IslandsExport;
use App\Filament\Resources\Islands\IslandResource;
use App\Jobs\ImportIslandPackJob;
use App\Models\Host;
use App\Support\IslandImporter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\File;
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
                Action::make('pack')->label('Upload island pack (ZIP with photos)')->icon('heroicon-o-archive-box-arrow-down')
                    ->modalDescription('One ZIP with islands.csv, photos, 360 photos and 3D models. Every row must say who gave permission and when. Islands arrive as DRAFTS. At most '.ImportPack::MAX_ISLANDS.' islands per file.')
                    ->schema([
                        FileUpload::make('file')->label('ZIP file')->disk('local')->directory('imports')->required()->maxSize(262144)
                            ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'multipart/x-zip']),
                        Select::make('host_id')->label('Broker or host these islands come from')->required()->searchable()
                            ->options(fn () => Host::orderByDesc('is_broker')->orderBy('display_name')->get()->mapWithKeys(fn (Host $h) => [$h->id => $h->display_name.($h->is_broker ? ' (broker)' : '')])),
                        DatePicker::make('agreed_on')->label('They agreed on')->required()->maxDate(now())->helperText('The day this broker or owner gave permission to publish these listings and photos.'),
                        Toggle::make('dry_run')->label('Check only (do not import)')->default(true),
                    ])
                    ->action(function (array $data) {
                        if (! $data['dry_run']) {
                            ImportIslandPackJob::dispatch($data['file'], (int) $data['host_id'], $data['agreed_on']);
                            Notification::make()->title('Import started')->body('The drafts appear in this list within a few minutes.')->success()->persistent()->send();

                            return;
                        }

                        $folder = storage_path('app/private/imports/check-'.Str::random(10));
                        try {
                            $pack = app(ImportPack::class);
                            $pack->unzip(Storage::disk('local')->path($data['file']), $folder);
                            $result = $pack->run($folder, false, (int) $data['host_id'], $data['agreed_on']);
                            $s = $result['summary'];
                            $problems = collect($result['rows'])->where('status', '!=', 'valid')->take(8)->map(fn ($r) => "Row {$r['row']}: {$r['message']}")->implode(' ');
                            Notification::make()->title('Check finished (nothing imported)')->body("Ready {$s['valid']} (waiting drafts are filled in), duplicates {$s['duplicate']}, errors {$s['error']}. ".$problems)
                                ->color($s['error'] ? 'warning' : 'success')->persistent()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Could not read the pack')->body($e->getMessage())->danger()->send();
                        } finally {
                            File::deleteDirectory($folder);
                            Storage::disk('local')->delete($data['file']);
                        }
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
