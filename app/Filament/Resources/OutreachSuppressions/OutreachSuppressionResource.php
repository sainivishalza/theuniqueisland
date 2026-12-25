<?php

namespace App\Filament\Resources\OutreachSuppressions;

use App\Filament\Resources\OutreachSuppressions\Pages\ManageOutreachSuppressions;
use App\Models\OutreachSuppression;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Addresses and domains that are never written to: people who said no thanks, bounced addresses, and any you add. */
class OutreachSuppressionResource extends Resource
{
    protected static ?string $model = OutreachSuppression::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static ?string $navigationLabel = 'Never email';

    protected static ?string $modelLabel = 'blocked address';

    protected static ?int $navigationSort = 92;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('email')->email()->maxLength(190)->requiredWithout('domain')->unique(ignoreRecord: true)->dehydrateStateUsing(fn ($s) => $s ? strtolower(trim($s)) : null),
            TextInput::make('domain')->maxLength(190)->requiredWithout('email')->helperText('A whole domain, such as example.com')->dehydrateStateUsing(fn ($s) => $s ? strtolower(trim($s)) : null),
            TextInput::make('reason')->default('manual')->hidden()->dehydrated(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('email')->searchable()->placeholder('-'),
            TextColumn::make('domain')->searchable()->placeholder('-'),
            TextColumn::make('reason')->badge()->formatStateUsing(fn (string $state) => OutreachSuppression::REASONS[$state] ?? $state),
            TextColumn::make('created_at')->label('Since')->date('j M Y')->sortable(),
        ])->recordActions([DeleteAction::make()->label('Allow emails again')]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOutreachSuppressions::route('/')];
    }
}
