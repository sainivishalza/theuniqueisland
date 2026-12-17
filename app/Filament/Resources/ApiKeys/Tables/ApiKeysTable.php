<?php

namespace App\Filament\Resources\ApiKeys\Tables;

use App\Models\ApiKey;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApiKeysTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable(),
            TextColumn::make('key_prefix')->label('Key')->formatStateUsing(fn ($state) => $state.'…'),
            TextColumn::make('rate_limit_per_minute')->label('Per minute'),
            IconColumn::make('is_active')->boolean(),
            TextColumn::make('last_used_at')->since()->placeholder('never'),
        ])->recordActions([
            Action::make('rotate')->icon('heroicon-o-arrow-path')->requiresConfirmation()
                ->modalDescription('The old key stops working immediately. The new key is shown once.')
                ->action(function (ApiKey $r) {
                    [$plain, $cols] = ApiKey::generate();
                    $r->update($cols);
                    Notification::make()->title('New key (copy it now, it is shown once)')->body($plain)->success()->persistent()->send();
                }),
            EditAction::make(),
        ])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
