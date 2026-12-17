<?php

namespace App\Filament\Resources\ApiKeys\Pages;

use App\Filament\Resources\ApiKeys\ApiKeyResource;
use App\Models\ApiKey;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateApiKey extends CreateRecord
{
    protected static string $resource = ApiKeyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        [$plain, $cols] = ApiKey::generate();
        $this->plainKey = $plain;

        return $data + $cols;
    }

    protected function afterCreate(): void
    {
        Notification::make()->title('API key created (copy it now, it is shown once)')->body($this->plainKey)->success()->persistent()->send();
    }

    private string $plainKey = '';
}
