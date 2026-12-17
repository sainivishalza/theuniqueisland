<?php

namespace App\Filament\Resources\Hosts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('display_name')
                    ->required(),
                TextInput::make('company'),
                TextInput::make('licence_no'),
                Textarea::make('bio')
                    ->columnSpanFull(),
                DateTimePicker::make('verified_at'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('plan')
                    ->required()
                    ->default('free'),
            ]);
    }
}
