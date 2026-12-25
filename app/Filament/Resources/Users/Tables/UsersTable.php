<?php

namespace App\Filament\Resources\Users\Tables;

use App\Actions\Account\MergeBuyers;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('email_verified_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('avatar')
                    ->searchable(),
                TextColumn::make('country')
                    ->searchable(),
                TextColumn::make('locale')
                    ->searchable(),
                TextColumn::make('currency')
                    ->searchable(),
                IconColumn::make('verified_buyer_at')->label('Verified buyer')->boolean()->getStateUsing(fn (User $record) => $record->verified_buyer_at !== null)->toggleable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('shortlist')->label('Shortlist')->icon('heroicon-o-heart')->color('gray')->modalSubmitAction(false)
                    ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                    ->modalContent(fn (User $record) => view('filament.shortlist', ['islands' => $record->favourites()->with('country')->latest('favourites.created_at')->limit(50)->get()])),
                Action::make('verifiedBuyer')->label(fn (User $record) => $record->verified_buyer_at ? 'Remove verified buyer' : 'Mark verified buyer')->icon('heroicon-o-shield-check')->color('gray')
                    ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)->requiresConfirmation()
                    ->modalDescription('A verified buyer sees private listings without their private link, when that is switched on in System, Panels. Mark only buyers whose identity and funds you checked.')
                    ->action(fn (User $record) => $record->forceFill(['verified_buyer_at' => $record->verified_buyer_at ? null : now()])->save()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('merge')->label('Merge duplicate buyers')->icon('heroicon-o-arrows-pointing-in')->color('gray')
                        ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)->requiresConfirmation()
                        ->modalDescription('Favourites, saved searches, enquiries, reviews and chats move to the account you keep. The other selected accounts are deleted. Only buyer accounts can be merged.')
                        ->schema(fn (Collection $records) => [Select::make('keep')->label('Keep this account')->required()->options($records->mapWithKeys(fn (User $u) => [$u->id => $u->name.' <'.$u->email.'>'])->all())])
                        ->action(function (Collection $records, array $data) {
                            $keep = $records->firstWhere('id', (int) $data['keep']);
                            $result = $keep ? app(MergeBuyers::class)($keep, $records) : 'Choose the account to keep.';
                            is_int($result) ? Notification::make()->title($result.' account(s) merged into '.$keep->email)->success()->send() : Notification::make()->title('Not merged')->body($result)->danger()->send();
                        })->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
