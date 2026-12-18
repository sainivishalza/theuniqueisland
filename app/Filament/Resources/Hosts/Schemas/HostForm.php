<?php

namespace App\Filament\Resources\Hosts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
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
                SpatieMediaLibraryFileUpload::make('photo')->collection('photo')->label('Public photo')->image()->avatar()->maxSize(5120),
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
                Select::make('plan_id')->label('Plan')->relationship('currentPlan', 'name')->placeholder('Default plan')->preload()
                    ->helperText('To activate a plan with its end date and an email to the host, use the Set plan action on the list.'),
            ]);
    }
}
