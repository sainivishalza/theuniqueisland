<?php

namespace App\Filament\Resources\ScrapeQueues;

use App\Filament\Resources\ScrapeQueues\Pages\CreateScrapeQueue;
use App\Filament\Resources\ScrapeQueues\Pages\EditScrapeQueue;
use App\Filament\Resources\ScrapeQueues\Pages\ListScrapeQueues;
use App\Filament\Resources\ScrapeQueues\Schemas\ScrapeQueueForm;
use App\Filament\Resources\ScrapeQueues\Tables\ScrapeQueuesTable;
use App\Models\ScrapeQueue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ScrapeQueueResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Integrations';

    protected static ?string $navigationLabel = 'Leads';

    protected static ?string $model = ScrapeQueue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ScrapeQueueForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScrapeQueuesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScrapeQueues::route('/'),
            'create' => CreateScrapeQueue::route('/create'),
            'edit' => EditScrapeQueue::route('/{record}/edit'),
        ];
    }
}
