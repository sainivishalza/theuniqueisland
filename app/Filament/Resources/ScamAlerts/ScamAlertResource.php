<?php

namespace App\Filament\Resources\ScamAlerts;

use App\Filament\Resources\ScamAlerts\Pages\ManageScamAlerts;
use App\Models\ScamAlert;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Warnings about fraud patterns, written by our team and published on `/scam-alerts`. */
class ScamAlertResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = ScamAlert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?string $navigationLabel = 'Scam alerts';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(150),
            Textarea::make('body')->required()->rows(8)->maxLength(5000)->helperText('Describe the pattern and what to do. Never name a private person or company unless a court or authority has found them guilty.'),
            Toggle::make('is_published')->label('Shown on the public page'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([TextColumn::make('title')->searchable(), IconColumn::make('is_published')->boolean()->label('Public'), TextColumn::make('created_at')->dateTime()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageScamAlerts::route('/')];
    }
}
