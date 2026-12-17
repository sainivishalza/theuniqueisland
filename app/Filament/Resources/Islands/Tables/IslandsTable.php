<?php

namespace App\Filament\Resources\Islands\Tables;

use App\Models\Island;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class IslandsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['host', 'country']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->state(fn (Island $r) => $r->getTranslation('title', 'en'))->searchable(query: fn ($query, $search) => $query->where('title', 'like', "%{$search}%")),
                TextColumn::make('country.name')->label('Country')->sortable(),
                TextColumn::make('listing_type')->badge(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'live' => 'success', 'pending' => 'warning', 'rejected', 'expired' => 'danger', default => 'gray',
                })->sortable(),
                TextColumn::make('sale_price')->money(fn (Island $r) => $r->sale_currency)->sortable(),
                TextColumn::make('rent_price_night')->label('Per night')->money(fn (Island $r) => $r->rent_currency)->sortable(),
                TextColumn::make('area_ha')->label('Area (ha)')->numeric(1)->sortable(),
                TextColumn::make('host.display_name')->label('Host')->toggleable(),
                IconColumn::make('is_featured')->boolean()->label('Featured'),
                IconColumn::make('is_verified')->boolean()->label('Verified')->toggleable(),
                IconColumn::make('is_demo')->boolean()->label('Demo')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'pending' => 'Pending', 'live' => 'Live', 'paused' => 'Paused', 'sold' => 'Sold', 'expired' => 'Expired', 'rejected' => 'Rejected']),
                SelectFilter::make('listing_type')->options(['sale' => 'Sale', 'rent' => 'Rent', 'both' => 'Both']),
                SelectFilter::make('country_code')->label('Country')->relationship('country', 'name'),
                TernaryFilter::make('is_featured'),
                TernaryFilter::make('is_demo')->label('Demo data'),
            ])
            ->recordActions([
                Action::make('approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Island $r) => $r->status === 'pending')
                    ->action(fn (Island $r) => $r->update(['status' => 'live', 'published_at' => now()])),
                Action::make('reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Island $r) => $r->status === 'pending')->requiresConfirmation()
                    ->action(fn (Island $r) => $r->update(['status' => 'rejected'])),
                Action::make('feature')->icon('heroicon-o-star')->color('warning')
                    ->label(fn (Island $r) => $r->is_featured ? 'Unfeature' : 'Feature')
                    ->action(fn (Island $r) => $r->update(['is_featured' => ! $r->is_featured])),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')->icon('heroicon-o-check-circle')->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'live', 'published_at' => now()])),
                    BulkAction::make('reject')->icon('heroicon-o-x-circle')->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'rejected'])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
