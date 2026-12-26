<?php

namespace App\Filament\Resources\MailMessages;

use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\MailMessages\Pages\ManageMailMessages;
use App\Models\Conversation;
use App\Models\Host;
use App\Models\MailMessage;
use App\Settings\SiteSettings;
use App\Support\Agent\Tidy;
use App\Support\MailText;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MailMessageResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Brokers';

    protected static ?string $model = MailMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $navigationLabel = 'Mail';

    protected static ?string $modelLabel = 'email';

    public static function getNavigationBadge(): ?string
    {
        // Chats with something unread, not single emails.
        $unread = MailMessage::where('direction', 'in')->where('is_spam', false)->whereNull('read_at')->whereNotIn('person', MailMessage::siteAddresses())->select('person', 'topic')->distinct();

        return (string) DB::query()->fromSub($unread, 'chats')->count() ?: null;
    }

    /** The same form writes a new message and a reply. */
    public static function compose(string $name): Action
    {
        return Action::make($name)->icon('heroicon-o-paper-airplane')
            ->schema([
                Select::make('host_id')->label('Broker')->searchable()->live()
                    ->options(fn () => Host::with('user')->orderByDesc('is_broker')->orderBy('display_name')->get()->filter(fn (Host $h) => $h->user)->mapWithKeys(fn (Host $h) => [$h->id => $h->display_name.' ('.$h->user->email.')']))
                    ->afterStateUpdated(fn (Set $set, $state) => $set('to', Host::with('user')->find($state)?->user?->email)),
                Select::make('template')->label('Ready template')->live()->dehydrated(false)
                    ->options(fn () => collect(app(SiteSettings::class)->mail_templates)->pluck('name')->all())
                    ->afterStateUpdated(function (Set $set, $state) {
                        if ($template = array_values(app(SiteSettings::class)->mail_templates)[$state] ?? null) {
                            $set('subject', $template['subject']);
                            $set('body', $template['body']);
                            $set('with_islands', (bool) ($template['with_islands'] ?? false));
                        }
                    }),
                Select::make('snippet')->label('Quick reply')->live()->dehydrated(false)
                    ->options(fn () => collect(app(SiteSettings::class)->reply_snippets)->pluck('name')->all())
                    ->afterStateUpdated(function (Set $set, Get $get, $state) {
                        if ($state === null || ! ($snippet = array_values(app(SiteSettings::class)->reply_snippets)[$state] ?? null)) {
                            return;
                        }
                        // Goes above the signature when there is one, else at the end.
                        $body = (string) $get('body');
                        $at = strpos($body, 'Kind regards');
                        $set('body', $at === false ? trim($body."\n\n".$snippet['text']) : rtrim(substr($body, 0, $at))."\n\n".$snippet['text']."\n\n".substr($body, $at));
                        $set('snippet', null);
                    }),
                TextInput::make('to')->label('To')->email()->required()->maxLength(160),
                TextInput::make('subject')->required()->maxLength(200)->rule(self::filledIn()),
                Textarea::make('body')->label('Message')->rows(14)->required()->maxLength(10000)->hintAction(Tidy::button())->rule(self::filledIn())
                    ->helperText('{name}, {company} and {sender} are filled in when sent. Replace anything in [square brackets] yourself.'),
                FileUpload::make('files')->label('Attachments (10 MB each at most)')->disk('local')->directory('mail-attachments/out')->visibility('private')->multiple()->maxFiles(5)->maxSize(10240)->storeFileNamesIn('file_names'),
                DateTimePicker::make('send_at')->label('Send later (optional, UTC)')->seconds(false)->minDate(fn () => now()),
                Toggle::make('with_islands')->label('Add the list of this broker\'s islands under the message'),
            ])
            ->action(function (array $data) {
                $mail = app(BrokerMail::class);
                $host = $mail->hostFor($data['to']);
                $sender = (string) auth()->user()?->name;
                $data['subject'] = $mail->personalise($data['subject'], $host, $sender);
                $body = $mail->personalise($data['body'], $host, $sender).($data['with_islands'] && $host ? "\n\nYour listings on our site:\n".$mail->listingLines($host) : '');
                try {
                    $files = collect($data['files'] ?? [])->map(fn (string $path) => ['path' => $path, 'name' => $data['file_names'][$path] ?? basename($path)])->values()->all();
                    if (! empty($data['send_at']) && Carbon::parse($data['send_at'])->isFuture()) {
                        $mail->schedule($data['to'], $data['subject'], $body, Carbon::parse($data['send_at']), $files);
                        Notification::make()->title('Scheduled')->body('It is in the list, marked Scheduled. Delete it there to cancel.')->success()->send();

                        return;
                    }
                    $mail->send($data['to'], $data['subject'], $body, $files);
                } catch (\Throwable $e) {
                    report($e);
                    Notification::make()->title('Not sent')->body('The mail server refused it. Check the address and the mailbox password.')->danger()->send();

                    return;
                }
                Notification::make()->title('Sent to '.$data['to'])->success()->send();
            });
    }

    /** Stops an email going out with a blank like [percentage] still in it. */
    private static function filledIn(): \Closure
    {
        return fn () => function (string $attribute, mixed $value, \Closure $fail) {
            if (preg_match('/\[[^\]\n]{2,40}\]/', (string) $value, $blank)) {
                $fail('Fill in '.$blank[0].' first.');
            }
        };
    }

    /** The newest email from this person, else the row itself: what a reply answers. */
    private static function lastReceived(MailMessage $row): MailMessage
    {
        return $row->inSameChat()->where('direction', 'in')->latest('sent_at')->latest('id')->first() ?? $row;
    }

    /** Chats with at least one email that fits. */
    private static function chats(\Closure $fits): \Closure
    {
        return fn ($query) => $query->whereExists($fits(MailMessage::sameChatAsRow('fit')));
    }

    private static function name(MailMessage $row): ?string
    {
        return $row->getAttribute('person_name') ?: MailText::correspondent($row)['name'];
    }

    /** @return array<int, array{path: string, name: string}> every file sent either way in this chat */
    private static function files(MailMessage $row): array
    {
        return $row->inSameChat()->whereNotNull('attachments')->latest('sent_at')->get()->flatMap(fn (MailMessage $m) => $m->attachments ?? [])->values()->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->newestPerChat()->select('mail_messages.*')
                ->selectSub(MailMessage::sameChatAsRow('m')->selectRaw('count(*)'), 'emails')
                ->selectSub(MailMessage::sameChatAsRow('u')->where('u.direction', 'in')->whereNull('u.read_at')->selectRaw('count(*)'), 'unread')
                ->selectSub(MailMessage::query()->from('mail_messages as n')->whereColumn('n.person', 'mail_messages.person')->whereColumn('n.email', 'n.person')->where('n.name', '!=', '')
                    ->latest('n.sent_at')->limit(1)->select('n.name'), 'person_name')
                ->with(['host' => fn ($q) => $q->withCount('islands')]))
            ->defaultSort('sent_at', 'desc')
            ->columns([
                TextColumn::make('direction')->label('Last')->badge()->formatStateUsing(fn (string $state) => ['in' => 'Received', 'due' => 'Scheduled'][$state] ?? 'Sent')->color(fn (string $state) => ['in' => 'success', 'due' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('person')->label('Person')->state(fn (MailMessage $r) => static::name($r) ?: $r->person)
                    ->description(fn (MailMessage $r) => (static::name($r) ? $r->person.' · ' : '').$r->getAttribute('emails').' email'.($r->getAttribute('emails') > 1 ? 's' : ''))
                    // A word from any older email of the chat finds it too.
                    ->searchable(query: fn ($query, string $search) => static::chats(fn ($all) => $all->where(fn ($q) => $q->where('fit.person', 'like', '%'.$search.'%')
                        ->orWhere('fit.name', 'like', '%'.$search.'%')->orWhere('fit.subject', 'like', '%'.$search.'%')))($query)),
                TextColumn::make('host.display_name')->label('Broker')->visibleFrom('md')->description(fn (MailMessage $r) => $r->host ? $r->host->islands_count.' islands' : null),
                TextColumn::make('subject')->limit(120)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->weight(fn (MailMessage $r) => $r->getAttribute('unread') ? 'bold' : null),
                TextColumn::make('sent_at')->label('Date')->visibleFrom('sm')->dateTime('j M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('source')->label('Show')->options(['people' => 'Mail from people', 'auto' => 'Automatic mail, no reply yet', 'site' => 'Notices from the site', 'all' => 'Everything'])->default('people')->selectablePlaceholder(false)
                    ->query(fn ($query, array $data) => match ($data['value'] ?? 'people') {
                        'site' => $query->whereIn('person', MailMessage::siteAddresses()),
                        'auto' => $query->whereNotExists(MailMessage::sameChatAsRow('hand')->where('hand.auto', false)),
                        'all' => $query,
                        // A chat of only automatic mail waits under its own choice until somebody writes.
                        default => static::chats(fn ($all) => $all->where('fit.auto', false))($query->whereNotIn('person', MailMessage::siteAddresses())),
                    }),
                SelectFilter::make('direction')->options(['in' => 'Received', 'out' => 'Sent', 'due' => 'Scheduled'])
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null) ? static::chats(fn ($all) => $all->where('fit.direction', $data['value']))($query) : $query),
                // Without junk hides a chat only when all of it is junk.
                TernaryFilter::make('is_spam')->label('Junk')->placeholder('Without junk')->trueLabel('Junk only')->falseLabel('Without junk')
                    ->queries(true: static::chats(fn ($all) => $all->where('fit.is_spam', true)), false: static::chats(fn ($all) => $all->where('fit.is_spam', false)), blank: static::chats(fn ($all) => $all->where('fit.is_spam', false))),
            ])
            ->recordAction('open')
            ->recordActions([
                Action::make('open')->icon('heroicon-o-chat-bubble-left-right')->modalHeading(fn (MailMessage $r) => $r->subject ?: '(no subject)')
                    ->modalContent(fn (MailMessage $r) => view('filament.mail-message', ['message' => $r->load('host')]))
                    ->modalSubmitAction(false)
                    ->mountUsing(function (MailMessage $record) {
                        $unread = $record->inSameChat()->whereNull('read_at')->get();
                        $unread->each(fn (MailMessage $m) => $m->update(['read_at' => now()]));
                    }),
                Action::make('files')->icon('heroicon-o-paper-clip')->label(fn (MailMessage $r) => count(static::files($r)).' file(s)')
                    ->visible(fn (MailMessage $r) => static::files($r) !== [])->modalSubmitActionLabel('Download')
                    ->schema(fn (MailMessage $r) => [Select::make('file')->options(collect(static::files($r))->pluck('name')->all())->default(0)->required()])
                    ->action(function (MailMessage $r, array $data) {
                        $file = static::files($r)[(int) $data['file']];

                        return Storage::disk('local')->download($file['path'], $file['name']);
                    }),
                Action::make('junk')->icon('heroicon-o-no-symbol')->color('gray')
                    ->label(fn (MailMessage $r) => static::lastReceived($r)->is_spam ? 'Not junk' : 'Junk')
                    ->visible(fn (MailMessage $r) => static::lastReceived($r)->direction === 'in')
                    // Everything received from the person moves with it, and their next messages arrive as junk too.
                    ->action(function (MailMessage $r) {
                        $junk = ! static::lastReceived($r)->is_spam;
                        // Junk is about the sender, so all their subjects move.
                        $received = MailMessage::where('person', $r->person)->where('direction', 'in');
                        $addresses = (clone $received)->distinct()->pluck('email');
                        $received->update(['is_spam' => $junk]);
                        $addresses->each(fn (string $email) => Conversation::syncEmail($email));
                    }),
                DeleteAction::make('cancel')->label('Cancel')->visible(fn (MailMessage $r) => $r->direction === 'due'),
                static::compose('reply')->fillForm(fn (MailMessage $r) => MailText::reply(static::lastReceived($r), (string) auth()->user()?->name)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMailMessages::route('/')];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['email', 'subject'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return (string) ('Mail: '.($record->subject ?: $record->email));
    }

    /** Opens the list filtered to this record. */
    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return static::getUrl('index', ['search' => (string) ($record->email)]);
    }
}
