<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Resources\Plans\Pages\ManagePlans;
use App\Models\Plan;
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
use Illuminate\Support\Str;

/** Host plans: name, price, length, how many islands, featured placement. Change them here at any time; hosts see the changes straight away. */
class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Plans';

    protected static string|\UnitEnum|null $navigationGroup = 'Brokers';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(60)->live(onBlur: true)->afterStateUpdated(fn ($state, $set, ?Plan $record) => $record ? null : $set('slug', Str::slug($state))),
            TextInput::make('slug')->required()->maxLength(60)->unique(ignoreRecord: true)->alphaDash(),
            TextInput::make('price')->numeric()->minValue(0)->required()->default(0)->helperText('0 makes it a free plan.'),
            TextInput::make('currency')->required()->length(3)->default('USD')->extraInputAttributes(['style' => 'text-transform: uppercase']),
            TextInput::make('period_days')->numeric()->minValue(0)->default(0)->required()->label('Length in days')->helperText('0 = never ends. 365 = one year.'),
            TextInput::make('max_islands')->numeric()->minValue(1)->label('Most islands allowed')->helperText('Leave empty for unlimited.'),
            TextInput::make('sort')->numeric()->default(0)->helperText('Lower numbers come first.'),
            Toggle::make('featured')->label('Feature the host\'s islands')->helperText('Their live islands are shown first in search and carry a Featured badge for as long as the plan runs.'),
            Toggle::make('is_active')->label('Hosts can request it')->default(true),
            Textarea::make('description')->rows(3)->maxLength(500)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->columns([
            TextColumn::make('name')->searchable(), TextColumn::make('price')->state(fn (Plan $r) => $r->isFree() ? 'Free' : $r->currency.' '.number_format((float) $r->price, 2)),
            TextColumn::make('period_days')->label('Days')->state(fn (Plan $r) => $r->period_days ?: 'No end'), TextColumn::make('max_islands')->label('Islands')->placeholder('Unlimited'),
            IconColumn::make('featured')->boolean(), IconColumn::make('is_active')->boolean()->label('On offer'), IconColumn::make('is_default')->boolean()->label('Default'),
            TextColumn::make('hosts_count')->counts('hosts')->label('Hosts'),
        ])->recordActions([EditAction::make(), DeleteAction::make()->requiresConfirmation()->modalDescription('Hosts on this plan fall back to the default plan.')]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlans::route('/')];
    }
}
