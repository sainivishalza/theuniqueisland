<?php

namespace App\Filament\Resources\OutreachLeads;

use App\Actions\Outreach\ListFromLinks;
use App\Filament\Resources\OutreachLeads\Pages\ManageOutreachLeads;
use App\Models\OutreachLead;
use App\Models\OutreachSuppression;
use App\Models\Provider;
use App\Support\Agent\Outreach;
use App\Support\ListingGoal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use RuntimeException;

/** Island brokers and law firms the agent found on the web, and where each invitation stands. */
class OutreachLeadResource extends Resource
{
    protected static ?string $model = OutreachLead::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static ?string $navigationLabel = 'Found brokers and lawyers';

    protected static ?string $modelLabel = 'found firm';

    protected static ?int $navigationSort = 91;

    public static function getNavigationBadge(): ?string
    {
        return (string) OutreachLead::where('status', 'replied')->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        $counts = fn () => OutreachLead::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return $table->defaultSort('score', 'desc')
            ->description(function () use ($counts) {
                $c = $counts();

                return 'Found: '.$c->sum().'. Written to: '.(($c['contacted'] ?? 0) + ($c['replied'] ?? 0) + ($c['interested'] ?? 0) + ($c['declined'] ?? 0) + ($c['joined'] ?? 0))
                    .'. Replied: '.(($c['replied'] ?? 0) + ($c['interested'] ?? 0) + ($c['joined'] ?? 0)).'. Said no: '.($c['declined'] ?? 0)
                    .'. Sent today: '.Outreach::sentToday().' of '.Outreach::cap().'. '.ListingGoal::line();
            })
            ->columns([
                TextColumn::make('name')->searchable()->wrap()->description(fn (OutreachLead $r) => $r->domain)->extraCellAttributes(['style' => 'min-width:14rem']),
                TextColumn::make('kind')->badge()->formatStateUsing(fn (string $state) => OutreachLead::KINDS[$state] ?? $state),
                TextColumn::make('country_code')->label('Country')->placeholder('-'),
                TextColumn::make('services')->label('Services')->badge()->formatStateUsing(fn ($state) => Provider::SERVICES[$state] ?? $state)->placeholder('-')->visibleFrom('lg'),
                TextColumn::make('listings')->label('Islands on their site')->listWithLineBreaks()->limitList(2)->placeholder('-')->visibleFrom('xl'),
                TextColumn::make('email')->label('Business address')->searchable()->placeholder('None published'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => OutreachLead::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => ['replied' => 'warning', 'interested' => 'success', 'joined' => 'success', 'declined' => 'gray', 'bounced' => 'danger'][$state] ?? 'info'),
                TextColumn::make('score')->label('Fit')->sortable()->tooltip('Law firms with both property transfer and immigration score highest. Brokers score by islands seen on their site.'),
                TextColumn::make('contacted_at')->label('Written to')->since()->sortable()->placeholder('-'),
                TextColumn::make('opened_at')->label('Opened the link')->since()->sortable()->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('kind')->options(OutreachLead::KINDS),
                SelectFilter::make('status')->options(OutreachLead::STATUSES),
            ])
            ->headerActions([
                Action::make('replyReport')->label('Who replies')->icon('heroicon-o-chart-bar')->color('gray')->modalSubmitAction(false)
                    ->modalContent(fn () => view('filament.reply-report', ['rows' => OutreachLead::replyReport()])),
            ])
            ->recordActions([
                Action::make('site')->label('Website')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->url(fn (OutreachLead $r) => $r->website, true),
                Action::make('fromLinks')->label('Add their listings')->icon('heroicon-o-link')->color('primary')
                    ->visible(fn (OutreachLead $r) => $r->kind === 'broker' && filled($r->email) && in_array($r->status, ['contacted', 'replied', 'interested', 'joined'], true))
                    ->modalDescription('Use this after the broker sent links and asked us to list them. Each island is drafted from their own page, without photos, and waits for your review. Nothing is sent to them.')
                    ->schema([
                        Textarea::make('links')->label('Links they sent, one per line (up to 5)')->rows(5)->required(),
                        Checkbox::make('agreed')->label('They asked us to list these')->accepted(),
                    ])
                    ->action(function (OutreachLead $r, array $data) {
                        try {
                            $result = app(ListFromLinks::class)($r, preg_split('/\R/', (string) $data['links']));
                        } catch (RuntimeException $e) {
                            Notification::make()->title('Nothing was added')->body($e->getMessage())->danger()->send();

                            return;
                        }
                        Notification::make()->title($result['added'].' island(s) added, waiting for review')->body(implode(' | ', $result['problems']))
                            ->color($result['added'] ? 'success' : 'warning')->persistent()->send();
                    }),
                Action::make('interested')->label('Interested')->icon('heroicon-o-hand-thumb-up')->color('success')
                    ->visible(fn (OutreachLead $r) => in_array($r->status, ['contacted', 'replied'], true))
                    ->action(function (OutreachLead $r) {
                        $r->update(['status' => 'interested']);
                        $r->syncProvider('interested');
                    }),
                Action::make('joined')->label('Joined')->icon('heroicon-o-check-badge')->color('success')
                    ->visible(fn (OutreachLead $r) => in_array($r->status, ['replied', 'interested'], true))
                    ->modalDescription('For a law firm, record the date it agreed in the lawyer directory before you publish it.')
                    ->requiresConfirmation()->action(fn (OutreachLead $r) => $r->update(['status' => 'joined'])),
                Action::make('stop')->label('Never email')->icon('heroicon-o-no-symbol')->color('danger')->requiresConfirmation()
                    ->visible(fn (OutreachLead $r) => ! in_array($r->status, ['declined', 'bounced', 'joined'], true))
                    ->action(function (OutreachLead $r) {
                        $r->update(['status' => 'declined']);
                        OutreachSuppression::addEmail($r->email, 'manual');
                        OutreachSuppression::addDomain($r->domain, 'manual');
                        $r->syncProvider('declined');
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageOutreachLeads::route('/')];
    }
}
