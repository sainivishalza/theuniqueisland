<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EnquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('island_id')
                    ->relationship('island', 'title')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                TextInput::make('type')
                    ->required()
                    ->default('general'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                TextInput::make('phone')
                    ->tel(),
                Textarea::make('message')
                    ->required()
                    ->columnSpanFull(),
                DatePicker::make('check_in'),
                DatePicker::make('check_out'),
                TextInput::make('guests')
                    ->numeric(),
                Select::make('status')->options(['new' => 'New', 'contacted' => 'Contacted', 'completed' => 'Completed', 'closed' => 'Closed'])
                    ->required()
                    ->default('new'),
            ]);
    }
}
