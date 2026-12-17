<?php

namespace App\Filament\Resources\ScamAlerts\Pages;

use App\Filament\Resources\ScamAlerts\ScamAlertResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageScamAlerts extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected static string $resource = ScamAlertResource::class;
}
