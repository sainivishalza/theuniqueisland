<?php

namespace App\Filament\Resources\CountryRegistries\Pages;

use App\Filament\Resources\CountryRegistries\CountryRegistryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCountryRegistries extends ManageRecords
{
    protected static string $resource = CountryRegistryResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add a registry')];
    }
}
