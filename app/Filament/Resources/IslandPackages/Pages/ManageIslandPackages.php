<?php

namespace App\Filament\Resources\IslandPackages\Pages;

use App\Filament\Resources\IslandPackages\IslandPackageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageIslandPackages extends ManageRecords
{
    protected static string $resource = IslandPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
