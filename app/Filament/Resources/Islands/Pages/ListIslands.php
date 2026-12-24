<?php

namespace App\Filament\Resources\Islands\Pages;

use App\Actions\Agent\WriteListing;
use App\Actions\Islands\ImportPack;
use App\Actions\Islands\UndoStatus;
use App\Exports\ArrayExport;
use App\Exports\IslandsExport;
use App\Filament\Resources\Islands\IslandResource;
use App\Jobs\ImportIslandPackJob;
use App\Models\Country;
use App\Models\Host;
use App\Models\Island;
use App\Support\Agent\ListingNotWritten;
use App\Support\Catalogue;
use App\Support\IslandImporter;
use App\Support\IslandVocab;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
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
            Action::make('writeListing')->label('Write a listing with AI')->icon('heroicon-o-sparkles')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->modalDescription('Paste what the broker sent. The AI writes a draft in every language from those details only; nothing is published until you check it and approve it.')
                ->schema([
                    Select::make('host_id')->label('Broker or owner')->required()->searchable()
                        ->options(fn () => Host::orderBy('display_name')->pluck('display_name', 'id')),
                    Select::make('country_code')->label('Country')->required()->searchable()->options(fn () => Country::orderBy('name')->pluck('name', 'code')),
                    Select::make('listing_type')->label('Listing for')->options(IslandVocab::LISTING_TYPES)->default('sale')->required(),
                    Textarea::make('details')->label('The broker\'s details')->rows(12)->required()->maxLength(20000),
                ])
                ->action(function (array $data) {
                    try {
                        $island = app(WriteListing::class)(Host::findOrFail($data['host_id']), $data['country_code'], $data['listing_type'], $data['details']);
                    } catch (ListingNotWritten $e) {
                        Notification::make()->title('No listing written')->body($e->getMessage())->warning()->send();

                        return;
                    }
                    Notification::make()->title('Draft written: '.$island->getTranslation('title', 'en'))->body('Check every fact before you approve it. A task to do so is added for today.')->success()
                        ->actions([Action::make('open')->label('Open the draft')->url(IslandResource::getUrl('edit', ['record' => $island]))])->send();
                }),
            Action::make('pins')->label(fn () => 'Place missing pins ('.Island::live()->whereNull('lat')->count().')')->icon('heroicon-o-map-pin')->color('gray')
                ->visible(fn () => (auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false) && Island::live()->whereNull('lat')->exists())->url(fn () => route('staff.pins')),
            Action::make('undo')->label(fn () => 'Undo last publish or hide ('.app(UndoStatus::class)->count().')')->icon('heroicon-o-arrow-uturn-left')->color('gray')
                ->visible(fn () => app(UndoStatus::class)->count() > 0)->requiresConfirmation()
                ->action(fn () => Notification::make()->title('Put back '.app(UndoStatus::class)->undo().' listing(s)')->success()->send()),
            Action::make('catalogue')->label('Catalogue PDF')->icon('heroicon-o-book-open')->color('gray')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->schema([Select::make('country')->options(fn () => Country::whereHas('islands', fn ($q) => $q->live())->orderBy('name')->pluck('name', 'code'))->required()->searchable()])
                ->modalDescription('Up to 60 live islands, cheapest first, with photo, size, price and link.')
                ->action(function (array $data) {
                    $country = Country::where('code', $data['country'])->firstOrFail();

                    return response()->streamDownload(fn () => print (Catalogue::pdf($country)), 'islands-'.strtolower($country->code).'.pdf');
                }),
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
                Action::make('pack')->label('Upload island pack (CSV and photos)')->icon('heroicon-o-archive-box-arrow-down')
                    ->modalDescription('Choose your CSV file and a ZIP of photos. Each picture goes to the island whose photo_1, photo_2 … columns name it. Islands arrive as DRAFTS. Up to '.ImportPack::MAX_ISLANDS.' islands and '.ImportPack::MAX_PHOTOS.' photos at a time.')
                    ->schema([
                        FileUpload::make('csv')->label('CSV file (optional if the ZIP has islands.csv)')->disk('local')->directory('imports')->maxSize(10240)
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
                        Select::make('stored')->label('ZIP already on the server')->live()
                            ->options(fn () => collect(Storage::disk('local')->files('imports/inbox'))->filter(fn (string $f) => str_ends_with(strtolower($f), '.zip'))
                                ->mapWithKeys(fn (string $f) => [$f => basename($f).' ('.round(Storage::disk('local')->size($f) / 1048576).' MB)']))
                            ->helperText('For large ZIPs, which often fail to upload in a browser: put them in storage/app/private/imports/inbox with the hosting file manager.'),
                        FileUpload::make('file')->label('ZIP with photos')->hidden(fn (Get $get) => filled($get('stored')))->disk('local')->directory('imports')->required(fn (Get $get) => blank($get('stored')))->maxSize(614400)
                            ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'multipart/x-zip']),
                        Select::make('host_id')->label('Broker or host these islands come from')->required()->searchable()
                            ->options(fn () => Host::orderByDesc('is_broker')->orderBy('display_name')->get()->mapWithKeys(fn (Host $h) => [$h->id => $h->display_name.($h->is_broker ? ' (broker)' : '')])),
                        DatePicker::make('agreed_on')->label('They agreed on')->required()->maxDate(now())->helperText('The day this broker or owner gave permission to publish these listings and photos.'),
                        Toggle::make('dry_run')->label('Check only (do not import)')->default(true),
                    ])
                    ->action(function (array $data) {
                        $stored = $data['stored'] ?? null;
                        // Only a name from the inbox list is accepted.
                        if ($stored && ! in_array($stored, Storage::disk('local')->files('imports/inbox'), true)) {
                            return;
                        }
                        $data['file'] = $stored ?: $data['file'];
                        if (! $data['dry_run']) {
                            ImportIslandPackJob::dispatch($data['file'], (int) $data['host_id'], $data['agreed_on'], $data['csv'] ?? null);
                            Notification::make()->title('Import started')->body('Islands appear within a few minutes. Their photos are added one island at a time, which can take an hour for a large upload.')->success()->persistent()->send();

                            return;
                        }

                        $folder = storage_path('app/private/imports/check-'.Str::random(10));
                        try {
                            $pack = app(ImportPack::class);
                            // Checking only looks at the names inside the ZIP, so nothing large is unpacked.
                            $zipPath = Storage::disk('local')->path($data['file']);
                            $csv = empty($data['csv']) ? null : Storage::disk('local')->path($data['csv']);
                            if (! $csv) {
                                $pack->unzip($zipPath, $folder);
                            } else {
                                $pack->checkCsv($csv);
                                File::ensureDirectoryExists($folder);
                                File::copy($csv, $folder.'/islands.csv');
                            }
                            $inside = array_map('strtolower', $pack->pictureNames($zipPath, (bool) $csv));
                            $lines = array_map('str_getcsv', file($folder.'/islands.csv'));
                            $columns = preg_grep('/^photo_\\d+$/', array_map(fn ($h) => strtolower(trim((string) $h)), $lines[0]));
                            $named = collect($lines)->skip(1)->flatMap(fn ($row) => array_map(fn ($i) => strtolower(trim((string) ($row[$i] ?? ''))), array_keys($columns)))->filter()->unique();
                            $found = $named->intersect($inside)->count();
                            $result = $pack->run($folder, false, (int) $data['host_id'], $data['agreed_on']);
                            $s = $result['summary'];
                            $problems = collect($result['rows'])->where('status', '!=', 'valid')->take(8)->map(fn ($r) => "Row {$r['row']}: {$r['message']}")->implode(' ');
                            Notification::make()->title('Check finished (nothing imported)')->body("Photos named in the CSV: {$named->count()}, found in the ZIP: {$found}. Ready {$s['valid']} (waiting drafts are filled in), duplicates {$s['duplicate']}, errors {$s['error']}. ".$problems)
                                ->color($s['error'] ? 'warning' : 'success')->persistent()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Could not read the pack')->body($e->getMessage())->danger()->send();
                        } finally {
                            File::deleteDirectory($folder);
                            Storage::disk('local')->delete(array_filter([$stored ? null : $data['file'], $data['csv'] ?? null]));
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
