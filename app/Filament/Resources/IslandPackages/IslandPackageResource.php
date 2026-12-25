<?php

namespace App\Filament\Resources\IslandPackages;

use App\Filament\Resources\IslandPackages\Pages\ManageIslandPackages;
use App\Models\Island;
use App\Models\IslandPackage;
use BackedEnum;
use Filament\Actions\DeleteAction;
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

/** Groups of islands offered together to investors, shown on /packages. */
class IslandPackageResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = IslandPackage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $navigationLabel = 'Island packages';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(160),
            TextInput::make('slug')->required()->maxLength(120)->regex('/^[a-z0-9-]+$/')->unique(ignoreRecord: true)->helperText('Lower-case letters, numbers and dashes: /packages/your-slug'),
            Textarea::make('intro')->rows(4)->maxLength(2000)->columnSpanFull(),
            Select::make('island_ids')->label('Islands')->multiple()->required()->searchable()->columnSpanFull()
                ->options(fn () => Island::where('status', 'live')->orderBy('slug')->limit(500)->get()->mapWithKeys(fn (Island $i) => [$i->id => $i->getTranslation('title', 'en').' ('.$i->country_code.')'])),
            Toggle::make('is_published')->label('Shown on /packages'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([TextColumn::make('title')->searchable(), TextColumn::make('island_ids')->label('Islands')->formatStateUsing(fn ($state) => count((array) $state)), IconColumn::make('is_published')->boolean()->label('Public')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageIslandPackages::route('/')];
    }
}
