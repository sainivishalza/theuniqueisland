<?php

namespace App\Filament\Resources\WantedPosts\Pages;

use App\Filament\Resources\WantedPosts\WantedPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageWantedPosts extends ManageRecords
{
    protected static string $resource = WantedPostResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
