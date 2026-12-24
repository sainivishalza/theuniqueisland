<?php

namespace App\Filament\Resources\Conversations;

use App\Actions\Deals\SummarizeDealRoom;
use App\Actions\Inbox\ReplyInConversation;
use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Models\AgentDraft;
use App\Models\Conversation;
use App\Models\Deal;
use App\Support\Agent\OutreachNotAllowed;
use App\Support\ChannelNotConnected;
use App\Support\Channels\ChannelRefused;
use App\Support\Channels\Meta;
use App\Support\Channels\WhatsApp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** One list for every channel. Each conversation belongs to one channel and is answered only there. */
class ConversationResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = -1;

    protected static ?string $model = Conversation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Inbox';

    protected static ?string $modelLabel = 'conversation';

    public static function getNavigationBadge(): ?string
    {
        return (string) Conversation::sum('unread') ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** The agent's unsent reply for this person, if it wrote one. */
    public static function pendingDraft(Conversation $conversation): ?AgentDraft
    {
        return match ($conversation->channel) {
            'email' => AgentDraft::where('to_email', $conversation->contact_key)->where('status', 'draft')->latest()->first(),
            'whatsapp', 'facebook', 'instagram' => AgentDraft::where('conversation_id', $conversation->id)->where('status', 'draft')->latest()->first(),
            default => null,
        };
    }

    /** Whether a reply can go out on this conversation's own channel now. */
    public static function canReply(Conversation $conversation): bool
    {
        return match ($conversation->channel) {
            'email', 'deal', 'site' => true,
            'whatsapp' => app(WhatsApp::class)->connected(),
            'facebook', 'instagram' => app(Meta::class)->connectedFor($conversation->channel),
            default => false,
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('host'))
            ->defaultSort('last_message_at', 'desc')
            // New messages appear on their own; the Refresh button does the same at once.
            ->poll('30s')
            ->columns([
                TextColumn::make('channel')->label('')->badge()
                    ->formatStateUsing(fn (string $state) => Conversation::CHANNELS[$state] ?? $state)
                    ->icon(fn (string $state) => Conversation::ICONS[$state] ?? null)
                    ->color(fn (string $state) => ['email' => 'gray', 'whatsapp' => 'success', 'facebook' => 'info', 'instagram' => 'warning', 'deal' => 'primary', 'site' => 'success'][$state] ?? 'gray'),
                TextColumn::make('contact_name')->label('From')->searchable(['contact_name', 'contact_key'])
                    ->state(fn (Conversation $r) => $r->contact_name ?: $r->contact_key)
                    ->description(fn (Conversation $r) => $r->contact_name ? $r->contact_key : null)
                    ->weight(fn (Conversation $r) => $r->unread ? 'bold' : null),
                TextColumn::make('host.display_name')->label('Broker')->visibleFrom('md'),
                TextColumn::make('last_preview')->label('Latest')->limit(120)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->visibleFrom('sm'),
                TextColumn::make('unread')->label('New')->badge()->color('danger')->formatStateUsing(fn (int $state) => $state ?: '')->visibleFrom('sm'),
                TextColumn::make('last_message_at')->label('Date')->since()->sortable(),
            ])
            ->recordAction('open')
            ->recordActions([
                Action::make('open')->icon('heroicon-o-envelope-open')
                    ->modalHeading(fn (Conversation $r) => (Conversation::CHANNELS[$r->channel] ?? $r->channel).': '.($r->contact_name ?: $r->contact_key))
                    ->modalContent(fn (Conversation $r) => view('filament.conversation', ['conversation' => $r, 'thread' => $r->thread(), 'draft' => self::pendingDraft($r)]))
                    ->modalSubmitAction(false)->mountUsing(fn (Conversation $record) => $record->markRead()),
                Action::make('summary')->label('Summary')->icon('heroicon-o-document-text')->color('gray')
                    ->visible(fn (Conversation $r) => $r->channel === 'deal')
                    ->action(function (Conversation $record) {
                        try {
                            $summary = app(SummarizeDealRoom::class)(Deal::findOrFail($record->dealId()));
                            Notification::make()->title('Summary of deal #'.$record->dealId().' (for you only)')->body(new HtmlString(nl2br(e($summary))))->info()->persistent()->send();
                        } catch (\RuntimeException $e) {
                            Notification::make()->title('No summary')->body($e->getMessage())->warning()->send();
                        }
                    }),
                Action::make('reply')->icon('heroicon-o-paper-airplane')
                    ->label(fn (Conversation $r) => 'Reply by '.(Conversation::CHANNELS[$r->channel] ?? $r->channel))
                    ->disabled(fn (Conversation $r) => ! self::canReply($r))
                    ->tooltip(fn (Conversation $r) => ! self::canReply($r) ? (Conversation::CHANNELS[$r->channel] ?? $r->channel).' is not connected yet, so replies cannot go out on it.' : null)
                    ->modalHeading(fn (Conversation $r) => 'Reply to '.($r->contact_name ?: $r->contact_key))
                    ->modalDescription('It goes only to this person, on this conversation\'s own channel. Check the agent\'s draft before you send it.')
                    ->fillForm(function (Conversation $r) {
                        $draft = self::pendingDraft($r);

                        return ['draft_id' => $draft?->id, 'subject' => $draft?->subject ?: 'Re: '.$r->last_preview, 'body' => $draft?->body];
                    })
                    ->schema([
                        Hidden::make('draft_id'),
                        TextInput::make('subject')->required(fn (Conversation $record) => $record->channel === 'email')->visible(fn (Conversation $record) => $record->channel === 'email')->maxLength(200),
                        Textarea::make('body')->label('Message')->rows(12)->required()->maxLength(10000),
                    ])
                    ->action(function (Conversation $record, array $data) {
                        try {
                            app(ReplyInConversation::class)($record, auth()->user(), $data['body'], $data['subject'] ?? null, filled($data['draft_id'] ?? null) ? (int) $data['draft_id'] : null);
                        } catch (ChannelNotConnected $e) {
                            Notification::make()->title($e->getMessage().' is not connected yet')->body('Nothing was sent.')->warning()->send();

                            return;
                        } catch (OutreachNotAllowed|ChannelRefused $e) {
                            Notification::make()->title('Not sent')->body($e->getMessage())->warning()->send();

                            return;
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()->title('Not sent')->body('The mail server refused it. Check the mailbox settings.')->danger()->send();

                            return;
                        }
                        Notification::make()->title('Sent to '.$record->contact_key)->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageConversations::route('/')];
    }
}
