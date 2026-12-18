<?php

namespace App\Filament\Resources\IslandQuestions;

use App\Filament\Resources\IslandQuestions\Pages\ListIslandQuestions;
use App\Models\IslandQuestion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Visitor questions on listings. Hosts answer them; staff can take a question (or an answer) off the page, or delete it. */
class IslandQuestionResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = IslandQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Questions';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('island.title')->label('Island')->state(fn (IslandQuestion $r) => $r->island?->getTranslation('title', 'en'))->wrap(),
            TextColumn::make('question')->limit(80)->tooltip(fn (IslandQuestion $r) => $r->question)->wrap(),
            TextColumn::make('answer')->limit(80)->tooltip(fn (IslandQuestion $r) => $r->answer)->placeholder('Not answered'),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'published' => 'success', 'hidden' => 'danger', default => 'gray'
            }),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options(['pending' => 'Waiting for the host', 'published' => 'Shown on the page', 'hidden' => 'Hidden']),
        ])->recordActions([
            Action::make('hide')->label('Take off the page')->icon('heroicon-o-eye-slash')->color('warning')->visible(fn (IslandQuestion $r) => $r->status !== 'hidden')
                ->requiresConfirmation()->action(fn (IslandQuestion $r) => $r->update(['status' => 'hidden'])),
            DeleteAction::make(),
        ])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListIslandQuestions::route('/')];
    }
}
