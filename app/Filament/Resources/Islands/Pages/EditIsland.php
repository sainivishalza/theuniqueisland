<?php

namespace App\Filament\Resources\Islands\Pages;

use App\Filament\Resources\Islands\IslandResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIsland extends EditRecord
{
    protected static string $resource = IslandResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
