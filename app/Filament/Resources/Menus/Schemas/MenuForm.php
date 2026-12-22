<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('location')->options(['header' => 'Header', 'footer' => 'Footer: Explore', 'footer_safety' => 'Footer: Buy with care', 'footer_company' => 'Footer: Company', 'footer_hosts' => 'Footer: For hosts'])->required()->unique(ignoreRecord: true),
            Repeater::make('items')->label('Links (drag to reorder)')->reorderable()->collapsible()->columnSpanFull()
                ->itemLabel(fn (array $state) => $state['label'] ?? 'Link')->schema([
                    TextInput::make('label')->required()->maxLength(40),
                    TextInput::make('url')->required()->maxLength(255)->helperText('Path like /buy or a full https:// URL'),
                    Toggle::make('new_tab'),
                ])->columns(3),
        ]);
    }
}
