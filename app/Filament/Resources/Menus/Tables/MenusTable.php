<?php

namespace App\Filament\Resources\Menus\Tables;

use App\Models\Menu;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('location')->badge(),
            TextColumn::make('items')->label('Links')->state(fn (Menu $r) => count($r->items ?? []).' links'),
            TextColumn::make('updated_at')->dateTime(),
        ])->recordActions([EditAction::make()]);
    }
}
