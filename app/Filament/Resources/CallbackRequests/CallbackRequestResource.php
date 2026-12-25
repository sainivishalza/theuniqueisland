<?php

namespace App\Filament\Resources\CallbackRequests;

use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\CallbackRequests\Pages\ListCallbackRequests;
use App\Filament\Support\ReadAction;
use App\Models\CallbackRequest;
use App\Models\MailMessage;
use App\Support\Agent\Tidy;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** People who asked to be called. Mark them done once you have phoned; delete after the retention period you set for yourself. */
class CallbackRequestResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = CallbackRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?string $navigationLabel = 'Call-back requests';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with(['island', 'deal']))->defaultSort('created_at', 'desc')->recordAction(ReadAction::NAME)->columns([
            TextColumn::make('name')->searchable(['name', 'email', 'phone'])->wrap()->description(fn (CallbackRequest $r) => $r->phone.' · '.$r->email),
            TextColumn::make('message')->limit(120)->wrap()->extraCellAttributes(['style' => 'min-width:16rem'])->placeholder('No message')
                ->description(fn (CallbackRequest $r) => (CallbackRequest::TOPICS[$r->topic] ?? $r->topic).($r->preferred_time ? ' · best time: '.$r->preferred_time : '')),
            TextColumn::make('island.slug')->label('Viewing of')->placeholder('Not about one island')->wrap()
                ->state(fn (CallbackRequest $r) => $r->island?->getTranslation('title', 'en'))
                ->description(fn (CallbackRequest $r) => trim(($r->visit_on ? 'Visit on '.$r->visit_on->toFormattedDateString() : '').($r->deal_id ? ' · deal #'.$r->deal_id : ''), ' ·')),
            TextColumn::make('status')->badge()->color(fn ($state) => ['new' => 'warning', 'spam' => 'danger'][$state] ?? 'success'),
            TextColumn::make('created_at')->label('Asked')->since()->sortable(),
        ])->filters([
            SelectFilter::make('kind')->label('Kind')->options(['viewing' => 'Viewings booked on an island page', 'call' => 'Other call-backs'])
                ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                    'viewing' => $query->whereNotNull('island_id'),
                    'call' => $query->whereNull('island_id'),
                    default => $query,
                }),
            SelectFilter::make('status')->options(['inbox' => 'New and done', 'new' => 'New', 'done' => 'Done', 'spam' => 'Spam'])->default('inbox')->selectablePlaceholder(false)
                ->query(fn ($query, array $data) => match ($data['value'] ?? 'inbox') {
                    'inbox' => $query->where('status', '!=', 'spam'),
                    default => $query->where('status', $data['value']),
                }),
        ])
            ->recordActions([ReadAction::make(fn (CallbackRequest $r) => [
                'Name' => $r->name, 'Phone' => $r->phone, 'Email' => $r->email, 'About' => CallbackRequest::TOPICS[$r->topic] ?? $r->topic,
                'Island' => $r->island?->getTranslation('title', 'en'), 'Visit on' => $r->visit_on?->toFormattedDateString(), 'Deal' => $r->deal_id ? '#'.$r->deal_id : null,
                'Best time to call' => $r->preferred_time, 'Asked on' => $r->created_at?->format('j M Y, H:i').' UTC', 'Message' => $r->message,
                'Your replies' => MailMessage::where('direction', 'out')->where('email', Str::lower($r->email))->where('sent_at', '>=', $r->created_at)->oldest('sent_at')->get()
                    ->map(fn (MailMessage $m) => $m->sent_at->format('j M Y, H:i').' UTC · '.$m->subject."\n".$m->body)->implode("\n\n"),
            ])->extraModalFooterActions([self::reply()]), self::reply(), ActionGroup::make([Action::make('done')->label('Mark done')->icon('heroicon-o-check')->visible(fn (CallbackRequest $r) => $r->status === 'new')->action(fn (CallbackRequest $r) => $r->update(['status' => 'done'])), Action::make('spam')->label('Mark as spam')->icon('heroicon-o-no-symbol')->color('warning')->visible(fn (CallbackRequest $r) => $r->status !== 'spam')
                ->action(fn (CallbackRequest $r) => $r->update(['status' => 'spam'])), Action::make('notSpam')->label('Not spam')->icon('heroicon-o-arrow-uturn-left')->visible(fn (CallbackRequest $r) => $r->status === 'spam')
                ->action(fn (CallbackRequest $r) => $r->update(['status' => 'new'])), DeleteAction::make()])], position: RecordActionsPosition::BeforeColumns);
    }

    /** Emails the person from the site's mailbox. The copy sent is kept under Mail, like any other message. */
    private static function reply(): Action
    {
        return Action::make('reply')->label('Reply')->icon('heroicon-o-paper-airplane')
            ->modalHeading(fn (CallbackRequest $r) => 'Reply to '.$r->name)->modalDescription(fn (CallbackRequest $r) => 'Goes to '.$r->email)->modalSubmitActionLabel('Send email')
            ->fillForm(fn (CallbackRequest $r) => [
                'subject' => 'Your call-back request to The Unique Island',
                'body' => 'Hello '.$r->name.",\n\nThank you for asking us to call you back.\n\n[write your reply here]\n\nKind regards,\n".auth()->user()?->name."\nThe Unique Island",
                'done' => true,
            ])
            ->schema([
                TextInput::make('subject')->required()->maxLength(200),
                Textarea::make('body')->label('Message')->rows(12)->required()->maxLength(10000)->hintAction(Tidy::button())
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) {
                        if (str_contains((string) $value, '[write your reply here]')) {
                            $fail('Write your reply in place of [write your reply here].');
                        }
                    }),
                Toggle::make('done')->label('Mark this request done'),
            ])
            ->action(function (CallbackRequest $r, array $data) {
                try {
                    app(BrokerMail::class)->send($r->email, $data['subject'], $data['body']);
                } catch (\Throwable $e) {
                    report($e);
                    Notification::make()->title('Not sent')->body('The mail server refused it. Check the address and the mailbox password.')->danger()->send();

                    return;
                }
                if ($data['done']) {
                    $r->update(['status' => 'done']);
                }
                Notification::make()->title('Sent to '.$r->email)->success()->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListCallbackRequests::route('/')];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'email'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return 'Call: '.$record->name;
    }
}
