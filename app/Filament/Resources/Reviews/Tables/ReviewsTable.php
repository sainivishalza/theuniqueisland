<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Models\Review;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['island', 'user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('island')->state(fn (Review $r) => $r->island->getTranslation('title', 'en')),
                TextColumn::make('user.name')->searchable(),
                TextColumn::make('rating')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state))->sortable(),
                TextColumn::make('body')->limit(60),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'approved' => 'success', 'pending' => 'warning', default => 'danger',
                }),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])])
            ->recordActions([
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')->visible(fn (Review $r) => $r->status !== 'approved')
                    ->action(fn (Review $r) => $r->update(['status' => 'approved'])),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')->visible(fn (Review $r) => $r->status !== 'rejected')
                    ->action(fn (Review $r) => $r->update(['status' => 'rejected'])),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
