<?php

namespace App\Filament\Resources\ScrapeQueues\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ScrapeQueueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('source')->required()->disabled(fn ($record) => $record !== null),
            TextInput::make('source_url')->url()->required()->unique(ignoreRecord: true),
            KeyValue::make('facts')->columnSpanFull()->helperText('Facts only: title, country, price, currency, size_ha. Never paste photos or descriptions from the source.'),
            Select::make('status')->options(['new' => 'New', 'contacted' => 'Contacted', 'permission' => 'Owner gave permission', 'rejected' => 'Rejected'])->required()->default('new'),
            Textarea::make('notes')->columnSpanFull()->rows(4)->helperText('Who you contacted, when, and what they said.'),
        ]);
    }
}
