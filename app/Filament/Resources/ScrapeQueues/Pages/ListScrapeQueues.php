<?php

namespace App\Filament\Resources\ScrapeQueues\Pages;

use App\Filament\Resources\ScrapeQueues\ScrapeQueueResource;
use App\Support\IslandImporter;
use App\Support\LeadImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ListScrapeQueues extends ListRecords
{
    protected static string $resource = ScrapeQueueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label('Import leads.csv')->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Upload scrapers/out/leads.csv. Only facts are stored. Links from sites other than the approved sources are refused.')
                ->schema([FileUpload::make('file')->label('leads.csv')->disk('local')->directory('imports')->required()->maxSize(5120)
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])])
                ->action(function (array $data) {
                    try {
                        $result = app(LeadImporter::class)->run(Storage::disk('local')->path($data['file']));
                    } catch (\Throwable $e) {
                        Notification::make()->title('Could not read the file')->body($e->getMessage())->danger()->send();

                        return;
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }

                    $name = 'lead-import-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.csv';
                    Storage::disk('local')->put("imports/reports/{$name}", IslandImporter::reportCsv($result['rows']));
                    $s = $result['summary'];

                    Notification::make()->title('Lead import finished')
                        ->body("Added {$s['created']}, already queued {$s['duplicate']}, refused {$s['rejected']}, errors {$s['error']}.")
                        ->color($s['rejected'] || $s['error'] ? 'warning' : 'success')->persistent()
                        ->actions([Action::make('report')->label('Download report')->url(URL::temporarySignedRoute('admin.import-report', now()->addHour(), ['file' => $name]), shouldOpenInNewTab: true)])
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
