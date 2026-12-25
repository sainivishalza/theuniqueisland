<?php

namespace App\Filament\Resources\ApiKeys\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ApiKeyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120)->helperText('Partner or app name'),
            TextInput::make('rate_limit_per_minute')->numeric()->minValue(1)->maxValue(10000)->default(120)->required(),
            Toggle::make('is_active')->default(true),
            TextInput::make('website')->url()->maxLength(255),
            TextInput::make('contact_name')->maxLength(120),
            TextInput::make('contact_email')->email()->maxLength(160),
            Textarea::make('about')->rows(3)->maxLength(1500)->columnSpanFull(),
            TextInput::make('partner_code')->label('Public widget code')->disabled()->dehydrated(false)->helperText('Set when the key is made. It is not a secret.'),
        ]);
    }
}
