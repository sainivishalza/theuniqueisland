<?php

namespace App\Filament\Resources\ApiKeys\Schemas;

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
        ]);
    }
}
