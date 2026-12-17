<?php

namespace App\Filament\Resources\Activities\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('created_at')->dateTime(), TextEntry::make('causer.name')->label('By')->placeholder('system'), TextEntry::make('description'),
            TextEntry::make('subject_type'), TextEntry::make('subject_id'),
            TextEntry::make('properties')->columnSpanFull()->state(fn ($record) => json_encode($record->properties, JSON_PRETTY_PRINT))->fontFamily('mono'),
        ]);
    }
}
