<?php

namespace App\Filament\Resources\IslandQuestions;

use App\Filament\Resources\IslandQuestions\Pages\ListIslandQuestions;
use App\Filament\Support\ReadAction;
use App\Models\IslandQuestion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Public questions: on listings (hosts answer) and general buying questions (our team or the agent answers). Answers wait for approval when that is on. */
class IslandQuestionResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = IslandQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Questions';

    public static function getNavigationBadge(): ?string
    {
        return (string) IslandQuestion::where('status', 'review')->orWhere(fn ($q) => $q->where('status', 'pending')->whereNull('island_id'))->count() ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->recordAction(ReadAction::NAME)->columns([
            TextColumn::make('island.title')->label('Island')->state(fn (IslandQuestion $r) => $r->island?->getTranslation('title', 'en') ?? 'General question')->wrap(),
            TextColumn::make('question')->limit(160)->wrap()->extraCellAttributes(['style' => 'min-width:18rem']),
            TextColumn::make('answer')->limit(160)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->placeholder('Not answered'),
            TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                'published' => 'success', 'hidden' => 'danger', 'review' => 'warning', default => 'gray'
            })->formatStateUsing(fn (string $state) => IslandQuestion::STATUSES[$state] ?? $state),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->filters([
            SelectFilter::make('status')->options(IslandQuestion::STATUSES),
        ])->recordActions([
            ReadAction::make(fn (IslandQuestion $r) => ['Island' => $r->island?->getTranslation('title', 'en'), 'Question' => $r->question, 'Answer' => $r->answer, 'Asked on' => $r->created_at?->format('j M Y, H:i').' UTC']),
            Action::make('answer')->label(fn (IslandQuestion $r) => $r->answer ? 'Edit and publish' : 'Answer and publish')->icon('heroicon-o-pencil-square')
                ->fillForm(fn (IslandQuestion $r) => ['answer' => $r->answer])
                ->schema([Textarea::make('answer')->rows(6)->required()->maxLength(1500)
                    ->helperText('Shown to everyone with the question. Leave out names, contact details and anything about a deal.')])
                ->action(fn (IslandQuestion $r, array $data) => $r->update(['answer' => trim($data['answer']), 'status' => 'published', 'answered_at' => now()])),
            Action::make('approve')->label('Approve and publish')->icon('heroicon-o-check-circle')->color('success')
                ->visible(fn (IslandQuestion $r) => $r->status === 'review' && filled($r->answer))
                ->action(fn (IslandQuestion $r) => $r->update(['status' => 'published', 'answered_at' => now()])),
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
