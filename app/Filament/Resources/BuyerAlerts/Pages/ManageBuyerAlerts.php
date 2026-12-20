<?php

namespace App\Filament\Resources\BuyerAlerts\Pages;

use App\Filament\Resources\BuyerAlerts\BuyerAlertResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBuyerAlerts extends ManageRecords
{
    protected static string $resource = BuyerAlertResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
