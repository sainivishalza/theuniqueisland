<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                DateTimePicker::make('email_verified_at'),
                TextInput::make('password')
                    ->password()
                    ->required(),
                TextInput::make('phone')
                    ->tel(),
                TextInput::make('avatar'),
                TextInput::make('country'),
                TextInput::make('locale')
                    ->required()
                    ->default('en'),
                TextInput::make('currency')
                    ->required()
                    ->default('USD'),
                Toggle::make('must_change_password')
                    ->required(),
                Select::make('roles')->relationship('roles', 'name')->multiple()->preload()
                    ->helperText('Moderators can review listings, hosts, reviews and enquiries. Only a super admin can change roles.')
                    ->disabled(fn () => ! auth()->user()?->hasRole('super_admin')),
            ]);
    }
}
