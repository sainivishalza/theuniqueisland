<?php

namespace App\Filament\Resources\BuyerAlerts;

use App\Filament\Resources\BuyerAlerts\Pages\ManageBuyerAlerts;
use App\Models\BuyerAlert;
use App\Models\Country;
use App\Support\Currency;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BuyerAlertResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = BuyerAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $navigationLabel = 'Buyer requests';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('email')->email()->required()->maxLength(160),
            Select::make('listing')->options(['sale' => 'To buy', 'rent' => 'To rent'])->default('sale')->required(),
            Select::make('country_code')->label('Country')->options(fn () => Country::orderBy('name')->pluck('name', 'code'))->searchable(),
            TextInput::make('max_price')->numeric()->minValue(0),
            Select::make('currency')->options(array_combine(Currency::SUPPORTED, Currency::SUPPORTED))->default('USD')->required(),
            TextInput::make('min_ha')->label('At least (hectares)')->numeric()->minValue(0),
            Toggle::make('send_to_buyer')->label('Email matches to the buyer (only if they asked for this)'),
            Toggle::make('active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at')->columns([
            TextColumn::make('name')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('country_code')->label('Country')->placeholder('Any'),
            TextColumn::make('max_price')->state(fn (BuyerAlert $r) => $r->max_price ? $r->currency.' '.number_format((float) $r->max_price) : 'Any'),
            IconColumn::make('send_to_buyer')->label('To buyer')->boolean(),
            IconColumn::make('active')->boolean(),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBuyerAlerts::route('/')];
    }
}
