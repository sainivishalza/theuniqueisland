<?php

namespace App\Filament\Resources\Countries\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CountryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('flag'),
                TextInput::make('currency')
                    ->required()
                    ->default('USD'),
                TextInput::make('island_count')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
