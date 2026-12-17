<?php

namespace App\Filament\Resources\Plans\Pages;

use App\Filament\Resources\Plans\PlanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePlans extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected static string $resource = PlanResource::class;
}
