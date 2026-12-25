<?php

namespace App\Filament\Resources\Tasks;

use App\Filament\Resources\Conversations\ConversationResource;
use App\Filament\Resources\Tasks\Pages\ManageTasks;
use App\Filament\Support\ReadAction;
use App\Models\Conversation;
use App\Models\Task;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TaskResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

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
            TextInput::make('title')->label('What to do')->required()->maxLength(200),
            Textarea::make('note')->label('Why, or more detail')->rows(3)->maxLength(1000),
            DatePicker::make('due_on')->required()->default(now()->addDay()),
            Select::make('deal_id')->label('Deal')->relationship('deal', 'buyer_name')->searchable()->preload(),
            Select::make('host_id')->label('Broker')->relationship('host', 'display_name')->searchable()->preload(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('due_on')
            ->modifyQueryUsing(fn ($query) => $query->with(['conversation', 'deal', 'host']))
            ->recordAction(ReadAction::NAME)
            ->columns([
                TextColumn::make('title')->label('What to do')->searchable()->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])
                    ->description(fn (Task $r) => Str::limit((string) $r->note, 140)),
                TextColumn::make('who')->state(fn (Task $r) => self::who($r))->placeholder('-')->wrap()
                    ->description(fn (Task $r) => self::about($r)),
                TextColumn::make('due_on')->label('When')->sortable()->badge()
                    ->state(fn (Task $r) => match (true) {
                        $r->done_at !== null => 'Done '.$r->done_at->format('j M'),
                        $r->due_on->isToday() => 'Today',
                        $r->due_on->isTomorrow() => 'Tomorrow',
                        $r->due_on->isPast() => 'Late since '.$r->due_on->format('j M'),
                        default => $r->due_on->format('j M Y'),
                    })
                    ->color(fn (Task $r) => match (true) {
                        $r->done_at !== null => 'success', $r->due_on->isToday() => 'warning', $r->due_on->isPast() => 'danger', default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('show')->options(['open' => 'To do', 'done' => 'Done', 'all' => 'Everything'])->default('open')->selectablePlaceholder(false)
                    ->query(fn ($query, array $data) => match ($data['value'] ?? 'open') {
                        'done' => $query->whereNotNull('done_at'),
                        'all' => $query,
                        default => $query->whereNull('done_at'),
                    }),
            ])
            ->emptyStateHeading('Nothing to do')
            ->recordActions([
                Action::make('chat')->label('Open chat')->icon('heroicon-o-chat-bubble-left-right')->visible(fn (Task $r) => $r->conversation_id !== null)
                    ->url(fn (Task $r) => ConversationResource::getUrl('index', ['tableAction' => 'open', 'tableActionRecord' => $r->conversation_id])),
                Action::make('done')->icon('heroicon-o-check')->color('success')->visible(fn (Task $r) => ! $r->done_at)->action(fn (Task $r) => $r->update(['done_at' => now()])),
                ActionGroup::make([
                    ReadAction::make(fn (Task $r) => ['What to do' => $r->title, 'Why' => $r->note, 'Who' => self::who($r), 'About' => self::about($r), 'Due' => $r->due_on->format('j M Y')]),
                    EditAction::make(), DeleteAction::make(),
                ]),
            ], position: RecordActionsPosition::BeforeColumns);
    }

    /** The person the task is about: from their chat, else the buyer of the deal, else the broker. */
    private static function who(Task $task): ?string
    {
        return $task->conversation?->contact_name ?: $task->deal?->buyer_name ?: $task->host?->display_name ?: (Str::match('/[\w.+-]+@[\w-]+\.[\w.-]*\w/', $task->title) ?: null);
    }

    /** Where they are: the chat's channel, the deal or the broker. */
    private static function about(Task $task): ?string
    {
        return match (true) {
            $task->conversation !== null => implode(' · ', array_filter([Conversation::CHANNELS[$task->conversation->channel] ?? $task->conversation->channel, $task->conversation->buyerSummary()])),
            $task->deal !== null => 'Buyer, deal #'.$task->deal_id,
            $task->host !== null => 'Broker',
            default => null,
        };
    }

    public static function getPages(): array
    {
        return ['index' => ManageTasks::route('/')];
    }
}
