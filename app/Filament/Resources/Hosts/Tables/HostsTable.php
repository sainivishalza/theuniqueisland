<?php

namespace App\Filament\Resources\Hosts\Tables;

use App\Models\Host;
use App\Notifications\HostApproved;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('display_name')
                    ->searchable(),
                TextColumn::make('company')
                    ->searchable(),
                TextColumn::make('licence_no')
                    ->searchable(),
                TextColumn::make('verified_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'approved' => 'success', 'pending' => 'warning', default => 'danger',
                })->searchable(),
                TextColumn::make('plan')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Host $r) => $r->status !== 'approved')->requiresConfirmation()
                    ->action(function (Host $r) {
                        $r->update(['status' => 'approved', 'verified_at' => $r->verified_at ?? now()]);
                        $r->user->assignRole('host');
                        $r->user->notify(new HostApproved);
                    }),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Host $r) => $r->status === 'pending')->requiresConfirmation()
                    ->action(fn (Host $r) => $r->update(['status' => 'rejected'])),
                Action::make('document')->label('ID document')->icon('heroicon-o-document')
                    ->visible(fn (Host $r) => $r->getFirstMedia('id_document') !== null)
                    ->action(fn (Host $r) => response()->download($r->getFirstMedia('id_document')->getPath(), $r->getFirstMedia('id_document')->file_name)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
