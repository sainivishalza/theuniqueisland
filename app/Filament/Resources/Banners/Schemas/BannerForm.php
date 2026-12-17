<?php

namespace App\Filament\Resources\Banners\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->required()->maxLength(120),
            Select::make('position')->options(['top' => 'Top bar', 'popup' => 'Popup'])->default('top')->required(),
            Textarea::make('body')->columnSpanFull()->rows(2),
            TextInput::make('link_url'),
            Select::make('style')->options(['info' => 'Info', 'promo' => 'Promo', 'warning' => 'Warning'])->default('info'),
            DateTimePicker::make('starts_at'), DateTimePicker::make('ends_at'),
            TagsInput::make('target_paths')->columnSpanFull()->placeholder('/buy')->helperText('Leave empty to show on every page. Otherwise list exact paths, e.g. / and /buy.'),
            Toggle::make('is_active')->default(true),
        ]);
    }
}
