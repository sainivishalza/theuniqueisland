<?php

namespace App\Filament\Resources\AgentDrafts;

use App\Actions\Agent\SendDraft;
use App\Filament\Resources\AgentDrafts\Pages\ManageAgentDrafts;
use App\Models\AgentChat;
use App\Models\AgentDraft;
use App\Support\Agent\Outreach;
use App\Support\Agent\OutreachNotAllowed;
use App\Support\Agent\Tidy;
use App\Support\ListingGoal;
use App\Support\ReplyTime;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use RuntimeException;

/** Replies the AI agent wrote, each waiting for a person, and conversations it handed over. Nothing here is sent without the Send button. */
class AgentDraftResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = AgentDraft::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'AI agent';

    protected static ?string $modelLabel = 'agent reply';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) AgentDraft::whereIn('status', ['draft', 'handed_off'])->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        $open = fn (AgentDraft $r) => in_array($r->status, ['draft', 'handed_off'], true);

        return $table->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['deal', 'reviewer']))
            ->columns([
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => AgentDraft::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ['draft' => 'warning', 'handed_off' => 'danger', 'sent' => 'success'][$state] ?? 'gray'),
                TextColumn::make('source_type')->label('From')->formatStateUsing(fn (string $state) => ['mail' => 'Email', 'enquiry' => 'Enquiry', 'chat' => 'Site chat', 'invite' => 'Invitation', 'followup' => 'Follow-up', 'lead_invite' => 'Invitation to a found firm', 'lead_followup' => 'Follow-up to a found firm', 'lawyer' => 'Lawyer invitation', 'match' => 'New island for a buyer', 'quiet' => 'Quiet buyer follow-up', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'instagram' => 'Instagram'][$state] ?? $state),
                TextColumn::make('to_email')->label('Person')->searchable()->placeholder('Chat visitor, no email yet'),
                TextColumn::make('subject')->limit(80)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->searchable(),
                TextColumn::make('handoff_reason')->label('Why it needs you')->limit(70)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->placeholder('-'),
                TextColumn::make('model')->label('AI used')->visibleFrom('lg')->placeholder('-'),
                TextColumn::make('created_at')->label('Written')->dateTime('j M Y H:i')->sortable(),
            ])
            ->description(fn () => 'Invitations and follow-ups sent today: '.Outreach::sentToday().' of '.Outreach::cap().'. '.ReplyTime::line().' '.ListingGoal::gapLine())
            ->filters([
                SelectFilter::make('status')->options(AgentDraft::STATUSES),
                SelectFilter::make('kind')->options(['replies' => 'Replies and chats', 'outreach' => 'Invitations and follow-ups'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'replies' => $query->whereNotIn('source_type', Outreach::TYPES),
                        'outreach' => $query->whereIn('source_type', Outreach::TYPES),
                        default => $query,
                    }),
            ])
            ->toolbarActions([
                BulkAction::make('sendOutreach')->label('Send selected invitations')->icon('heroicon-o-paper-airplane')
                    ->modalDescription('Sends each selected invitation or follow-up as it is written, within today\'s limit. Replies, chats and anything handed to you are skipped.')
                    ->requiresConfirmation()->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records, SendDraft $send) {
                        $sent = 0;
                        $skipped = 0;
                        foreach ($records->take(50) as $r) {
                            if ($r->status !== 'draft' || ! in_array($r->source_type, Outreach::TYPES, true)) {
                                $skipped++;

                                continue;
                            }
                            try {
                                $send($r, auth()->user(), (string) $r->subject, (string) $r->body);
                                $sent++;
                            } catch (OutreachNotAllowed|RuntimeException) {
                                $skipped++;
                            }
                        }
                        Notification::make()->title("{$sent} sent, {$skipped} skipped.")->success()->send();
                    }),
            ])
            ->recordAction('open')
            ->recordActions([
                Action::make('open')->icon('heroicon-o-eye')->modalHeading(fn (AgentDraft $r) => $r->subject ?: 'Conversation')
                    ->modalContent(fn (AgentDraft $r) => view('filament.agent-draft', ['draft' => $r]))->modalSubmitAction(false),
                Action::make('send')->label('Check and send')->icon('heroicon-o-paper-airplane')->color('primary')
                    ->visible(fn (AgentDraft $r) => $open($r) && $r->to_email)
                    ->fillForm(fn (AgentDraft $r) => ['subject' => $r->subject, 'body' => $r->body])
                    ->schema([
                        TextInput::make('subject')->required()->maxLength(200),
                        Textarea::make('body')->label('Reply')->rows(14)->required()->maxLength(10000)->hintAction(Tidy::button())
                            ->helperText('Read it as if you wrote it. Nothing goes until you press Send.'),
                    ])
                    ->modalSubmitActionLabel('Send')
                    ->action(function (AgentDraft $r, array $data) {
                        try {
                            app(SendDraft::class)($r, auth()->user(), $data['subject'], $data['body']);
                        } catch (OutreachNotAllowed $e) {
                            Notification::make()->title('Not sent')->body($e->getMessage())->warning()->send();

                            return;
                        } catch (\Throwable $e) {
                            report($e);
                            Notification::make()->title('Not sent')->body('The mail server refused it. Check the address and the mailbox password.')->danger()->send();

                            return;
                        }
                        Notification::make()->title('Sent to '.$r->to_email)->success()->send();
                    }),
                Action::make('drop')->label('Drop')->icon('heroicon-o-x-mark')->color('gray')->visible($open)
                    ->action(fn (AgentDraft $r) => $r->update(['status' => 'discarded', 'reviewed_by' => auth()->id(), 'reviewed_at' => now()])),
                Action::make('giveBack')->label('Give the chat back to the AI')->icon('heroicon-o-arrow-uturn-left')->color('gray')->requiresConfirmation()
                    ->visible(fn (AgentDraft $r) => $r->source_type === 'chat' && AgentChat::whereKey($r->source_id)->whereNotNull('handed_off_at')->exists())
                    ->action(function (AgentDraft $r) {
                        AgentChat::whereKey($r->source_id)->update(['handed_off_at' => null]);
                        $r->update(['status' => 'discarded', 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
                        Notification::make()->title('The AI will answer this visitor\'s next message.')->success()->send();
                    }),
                Action::make('resume')->label('Let the agent reply on this deal again')->icon('heroicon-o-arrow-path')->color('gray')
                    ->visible(fn (AgentDraft $r) => (bool) $r->deal?->agent_paused_at)->requiresConfirmation()
                    ->action(fn (AgentDraft $r) => $r->deal->update(['agent_paused_at' => null])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAgentDrafts::route('/')];
    }
}
