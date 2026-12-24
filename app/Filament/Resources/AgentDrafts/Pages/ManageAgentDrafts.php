<?php

namespace App\Filament\Resources\AgentDrafts\Pages;

use App\Filament\Resources\AgentDrafts\AgentDraftResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageAgentDrafts extends ManageRecords
{
    protected static string $resource = AgentDraftResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')->label('Refresh')->icon('heroicon-o-arrow-path')->color('gray')
                ->action(fn () => $this->flushCachedTableRecords()),
        ];
    }
}
