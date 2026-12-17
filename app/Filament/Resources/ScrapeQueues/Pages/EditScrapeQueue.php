<?php

namespace App\Filament\Resources\ScrapeQueues\Pages;

use App\Filament\Resources\ScrapeQueues\ScrapeQueueResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditScrapeQueue extends EditRecord
{
    protected static string $resource = ScrapeQueueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
