<?php

namespace App\Filament\Resources\CountryRegistries;

use App\Filament\Resources\CountryRegistries\Pages\ManageCountryRegistries;
use App\Models\Country;
use App\Models\CountryRegistry;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Each country's official land registry. Where a sign-in is needed, the site gives you the link and a checklist; it never signs in itself. */
class CountryRegistryResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $model = CountryRegistry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $navigationLabel = 'Land registries';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('country_code')->label('Country')->required()->searchable()->options(fn () => Country::orderBy('name')->pluck('name', 'code'))->unique(ignoreRecord: true),
            TextInput::make('name')->label('Registry name')->required()->maxLength(160),
            TextInput::make('url')->label('Official address')->url()->required()->maxLength(500),
            Select::make('access')->options(CountryRegistry::ACCESS)->required()->default('login'),
            TextInput::make('lookup_url')->label('Look-up address, with {title} where the title number goes')->url()->maxLength(500),
            Toggle::make('automation_allowed')->label('This registry\'s terms allow automated look-ups')->helperText('Turn on only after reading the registry\'s own terms. Off: you check it yourself from the link.'),
            Textarea::make('checklist')->label('What to check there')->rows(4)->maxLength(2000)->placeholder("Owner's name matches the title\nNo mortgage or claim noted\nArea matches the listing"),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('country_code')->columns([
            TextColumn::make('country_code')->label('Country')->searchable(),
            TextColumn::make('name')->searchable(),
            TextColumn::make('access')->badge()->formatStateUsing(fn (string $state) => CountryRegistry::ACCESS[$state] ?? $state),
            IconColumn::make('automation_allowed')->label('Automated')->boolean(),
        ])->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCountryRegistries::route('/')];
    }
}
