<?php

namespace App\Filament\Resources\SearchTerms\Pages;

use App\Actions\Seo\ImportSearchTerms;
use App\Filament\Resources\SearchTerms\SearchTermResource;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ManageSearchTerms extends ManageRecords
{
    protected static string $resource = SearchTermResource::class;

    public function getSubheading(): ?string
    {
        return 'In Google Search Console open Performance, press Export, choose CSV, and upload Queries.csv or Pages.csv here.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')->label('Upload export')->icon('heroicon-o-arrow-up-tray')
                ->schema([FileUpload::make('file')->disk('local')->directory('search-imports')->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])->maxSize(2048)->required()])
                ->action(function (array $data) {
                    try {
                        $count = app(ImportSearchTerms::class)(Storage::disk('local')->path($data['file']));
                        Notification::make()->title($count.' rows imported')->success()->send();
                    } catch (RuntimeException $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }
                }),
        ];
    }
}
