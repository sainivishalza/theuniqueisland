<?php

namespace App\Filament\Resources\ListingTranslations;

use App\Filament\Resources\ListingTranslations\Pages\ManageListingTranslations;
use App\Models\ListingTranslation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** AI translations of listing texts, shown on a listing only after someone approves them here. */
class ListingTranslationResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $model = ListingTranslation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static ?string $navigationLabel = 'Listing translations';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('island')->where('status', 'draft');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Textarea::make('text')->required()->rows(14)->columnSpanFull()]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('island.title')->label('Island'),
                TextColumn::make('locale')->label('Language')->formatStateUsing(fn (string $state) => \Locale::getDisplayLanguage($state, 'en')),
                TextColumn::make('text')->limit(120)->wrap(),
            ])
            ->recordActions([
                EditAction::make()->label('Read and edit'),
                Action::make('approve')->label('Approve')->icon('heroicon-o-check')->requiresConfirmation()->action(fn (ListingTranslation $record) => $record->approve()),
                Action::make('discard')->label('Discard')->icon('heroicon-o-x-mark')->color('gray')->action(fn (ListingTranslation $record) => $record->update(['status' => 'discarded'])),
            ])
            ->toolbarActions([
                BulkAction::make('approveSelected')->label('Approve selected')->requiresConfirmation()->action(fn (Collection $records) => $records->each->approve()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageListingTranslations::route('/')];
    }
}
