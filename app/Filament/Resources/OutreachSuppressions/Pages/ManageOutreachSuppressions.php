<?php

namespace App\Filament\Resources\OutreachSuppressions\Pages;

use App\Filament\Resources\OutreachSuppressions\OutreachSuppressionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageOutreachSuppressions extends ManageRecords
{
    protected static string $resource = OutreachSuppressionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add an address')];
    }
}
