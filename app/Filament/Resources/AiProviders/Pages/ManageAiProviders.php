<?php

namespace App\Filament\Resources\AiProviders\Pages;

use App\Filament\Resources\AiProviders\AiProviderResource;
use App\Models\AiProvider;
use App\Support\Agent\OpenAiCompatibleBrain;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageAiProviders extends ManageRecords
{
    protected static string $resource = AiProviderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testAll')->label('Test all')->icon('heroicon-o-signal')->color('gray')->action(function () {
                $lines = AiProvider::where('is_active', true)->orderBy('sort')->get()->filter(fn (AiProvider $p) => $p->api_key !== '')
                    ->map(fn (AiProvider $p) => ($problem = app(OpenAiCompatibleBrain::class)->test($p)) === null ? '✅ '.$p->name.' ('.$p->model.') works' : '❌ '.$p->name.' ('.$p->model.'): it '.$problem);
                Notification::make()->title('Tested '.$lines->count().' AI services')->body($lines->map(fn (string $line) => e($line))->implode('<br>'))->persistent()->send();
            }),
            CreateAction::make()->after(fn (AiProvider $record) => $record->placeByRank()),
        ];
    }
}
