<?php

namespace App\Filament\Resources\CountryGuides\Pages;

use App\Filament\Resources\CountryGuides\CountryGuideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCountryGuides extends ManageRecords
{
    protected static string $resource = CountryGuideResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New guide')->mutateDataUsing(fn (array $data) => $data + ['status' => 'draft'])];
    }
}
