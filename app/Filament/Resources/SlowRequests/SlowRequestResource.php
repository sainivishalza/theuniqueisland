<?php

namespace App\Filament\Resources\SlowRequests;

use App\Filament\Resources\SlowRequests\Pages\ManageSlowRequests;
use App\Models\SlowRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Slow pages and database queries from the last 14 days. The limit is set in System, Panels. */
class SlowRequestResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $model = SlowRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Slow pages';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime()->label('When'),
                TextColumn::make('kind')->badge(),
                TextColumn::make('path')->searchable(),
                TextColumn::make('ms')->label('Milliseconds')->numeric()->sortable(),
                TextColumn::make('detail')->label('Query')->limit(80)->wrap()->toggleable(),
            ])
            ->filters([SelectFilter::make('kind')->options(['page' => 'Pages', 'query' => 'Database queries'])]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageSlowRequests::route('/')];
    }
}
