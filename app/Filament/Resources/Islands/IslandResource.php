<?php

namespace App\Filament\Resources\Islands;

use App\Filament\Resources\Islands\Pages\CreateIsland;
use App\Filament\Resources\Islands\Pages\EditIsland;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\Islands\Schemas\IslandForm;
use App\Filament\Resources\Islands\Tables\IslandsTable;
use App\Models\Island;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class IslandResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = Island::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return IslandForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IslandsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIslands::route('/'),
            'create' => CreateIsland::route('/create'),
            'edit' => EditIsland::route('/{record}/edit'),
        ];
    }
}
