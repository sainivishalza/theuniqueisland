<?php

namespace App\Filament\Resources\Tasks;

use App\Filament\Resources\Tasks\Pages\ManageTasks;
use App\Models\Task;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TaskResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = Task::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static ?string $navigationLabel = 'Tasks';

    public static function getNavigationBadge(): ?string
    {
        return (string) Task::whereNull('done_at')->whereDate('due_on', '<=', now())->count() ?: null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(200),
            DatePicker::make('due_on')->required()->default(now()->addDay()),
            Select::make('deal_id')->label('Deal')->relationship('deal', 'buyer_name')->searchable()->preload(),
            Select::make('host_id')->label('Broker')->relationship('host', 'display_name')->searchable()->preload(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('due_on')->columns([
            TextColumn::make('title')->searchable()->wrap(),
            TextColumn::make('due_on')->date()->sortable()->color(fn (Task $r) => ! $r->done_at && $r->due_on->isPast() ? 'danger' : null),
            TextColumn::make('deal.buyer_name')->label('Deal')->placeholder('-'),
            TextColumn::make('host.display_name')->label('Broker')->placeholder('-'),
            IconColumn::make('done_at')->label('Done')->boolean()->state(fn (Task $r) => $r->done_at !== null),
        ])->recordActions([Action::make('done')->icon('heroicon-o-check')->color('success')->visible(fn (Task $r) => ! $r->done_at)->action(fn (Task $r) => $r->update(['done_at' => now()])), EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTasks::route('/')];
    }
}
