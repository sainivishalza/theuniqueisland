<?php

namespace App\Filament\Resources\Deals;

use App\Actions\Deals\AskBrokerReview;
use App\Actions\Deals\DraftCaseStudy;
use App\Actions\Deals\SendIntroductionSlip;
use App\Filament\Resources\Deals\Pages\ManageDeals;
use App\Filament\Resources\MailMessages\MailMessageResource;
use App\Models\Deal;
use App\Models\Host;
use App\Models\Island;
use App\Models\Provider;
use App\Models\Task;
use App\Support\BuyerRecord;
use App\Support\BuyerScore;
use App\Support\Currency;
use App\Support\DealTimeline;
use App\Support\Invoice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class DealResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $model = Deal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Deal pipeline';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('buyer_name')->required()->maxLength(120),
            TextInput::make('buyer_email')->email()->maxLength(160),
            Select::make('island_id')->label('Island')->options(fn () => Island::get()->mapWithKeys(fn (Island $i) => [$i->id => $i->getTranslation('title', 'en')]))->searchable(),
            Select::make('host_id')->label('Host or broker')->options(fn () => Host::orderBy('display_name')->pluck('display_name', 'id'))->searchable(),
            Select::make('provider_id')->label('Partner firm in the deal chat')->searchable()
                ->options(fn () => Provider::where('is_published', true)->orderBy('name')->pluck('name', 'id'))
                ->helperText('Only published firms. The firm sees this deal in its partner area once you have invited it there.'),
            Select::make('stage')->options(Deal::STAGES)->default('lead')->required(),
            Select::make('currency')->options(array_combine(Currency::SUPPORTED, Currency::SUPPORTED))->default('USD')->required(),
            TextInput::make('sale_value')->label('Sale or rental value')->numeric()->minValue(0),
            TextInput::make('commission_percent')->label('Commission %')->numeric()->minValue(0)->maxValue(100),
            Select::make('co_host_id')->label('Second broker sharing the commission (optional)')->options(fn () => Host::orderBy('display_name')->pluck('display_name', 'id'))->searchable()->different('host_id'),
            TextInput::make('co_host_share')->label('Second broker\'s share of the commission %')->numeric()->minValue(0)->maxValue(100)->requiredWith('co_host_id'),
            DatePicker::make('paid_on')->label('Commission received on'),
            Textarea::make('notes')->helperText('Staff only. The broker never sees this.')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with(['island', 'host']))->filters([SelectFilter::make('stage')->options(Deal::STAGES)])->defaultSort('buyer_score', 'desc')->columns([
            TextColumn::make('buyer_name')->searchable(),
            TextColumn::make('buyer_score')->label('Buyer')->sortable()->badge()->placeholder('Not scored')
                ->formatStateUsing(fn ($state) => BuyerScore::label((int) $state).' ('.$state.')')
                ->color(fn ($state) => ['Hot' => 'success', 'Warm' => 'warning'][BuyerScore::label((int) $state)] ?? 'gray')
                ->tooltip(fn (Deal $r) => $r->buyer_signals ? implode("\n", $r->buyer_signals) : 'Nothing stated yet about budget, funds, financing or timing.'),
            TextColumn::make('island.title')->label('Island')->searchable(),
            TextColumn::make('host.display_name')->label('Host or broker')
                ->description(fn (Deal $r) => $r->host?->is_broker ? ($r->host->agreement_accepted_at ? 'Agreement accepted '.$r->host->agreement_accepted_at->toFormattedDateString() : 'Commission agreement not accepted yet') : null)
                ->color(fn (Deal $r) => $r->needsAgreement() ? 'danger' : null),
            TextColumn::make('stage')->badge()->formatStateUsing(fn (string $state) => Deal::STAGES[$state] ?? $state),
            TextColumn::make('sale_value')->label('Value')->state(fn (Deal $r) => $r->sale_value === null ? null : $r->currency.' '.number_format((float) $r->sale_value)),
            TextColumn::make('commission_amount')->label('Commission')->state(fn (Deal $r) => $r->commission_amount === null ? null : $r->currency.' '.number_format((float) $r->commission_amount, 2))
                ->description(fn (Deal $r) => ($split = $r->commissionSplit()) ? 'Second broker '.$r->currency.' '.number_format($split['second'], 2).', rest '.number_format($split['rest'], 2) : null),
            TextColumn::make('introduced_at')->label('Introduced')->date()->placeholder('No slip'),
            TextColumn::make('broker_answer')->label('Broker says')->badge()->placeholder('-')->toggleable(),
            TextColumn::make('buyer_answer')->label('Buyer says')->badge()->placeholder('-')->toggleable(),
            TextColumn::make('paid_on')->date(),
        ])->recordActions([
            Action::make('score')->label('Score again')->icon('heroicon-o-arrow-path')->color('gray')
                ->action(fn (Deal $record) => app(BuyerScore::class)->refresh($record)),
            Action::make('offers')->icon('heroicon-o-arrows-right-left')->color('gray')->modalHeading('Offers and counter offers')->modalSubmitActionLabel('Add')
                ->modalContent(fn (Deal $record) => view('filament.deal-offers', ['offers' => $record->offers()->get()]))
                ->fillForm(fn (Deal $record) => ['by' => 'buyer', 'currency' => $record->currency])
                ->schema([
                    Select::make('by')->options(['buyer' => 'Buyer offers', 'seller' => 'Seller counters'])->required(),
                    TextInput::make('amount')->numeric()->minValue(1)->required(),
                    Select::make('currency')->options(array_combine(Currency::SUPPORTED, Currency::SUPPORTED))->required(),
                    TextInput::make('note')->maxLength(500),
                ])
                ->action(function (Deal $record, array $data) {
                    $record->offers()->create($data);
                    if ($record->stage === 'lead' || $record->stage === 'viewing') {
                        $record->update(['stage' => 'offer']);
                        $record->remindAgreement();
                    }
                }),
            Action::make('task')->label('Add task')->icon('heroicon-o-clock')->color('gray')
                ->schema([TextInput::make('title')->required()->maxLength(200), DatePicker::make('due_on')->required()->default(now()->addDay())])
                ->action(fn (Deal $record, array $data) => Task::create($data + ['deal_id' => $record->id, 'host_id' => $record->host_id])),
            Action::make('slip')->label('Send introduction slip')->icon('heroicon-o-identification')->color('gray')->requiresConfirmation()
                ->modalDescription('Emails the broker or owner the buyer\'s name, the island and today\'s date. The buyer\'s email and phone are not included.')
                ->visible(fn (Deal $record) => ! $record->introduced_at && $record->host?->user?->email && $record->island)
                ->action(fn (Deal $record) => app(SendIntroductionSlip::class)($record)
                    ? Notification::make()->title('Introduction slip sent')->success()->send()
                    : Notification::make()->title('Not sent: the seller has no working email')->warning()->send()),
            Action::make('timeline')->label('Record PDF')->icon('heroicon-o-document-check')->color('gray')
                ->action(fn (Deal $record) => response()->streamDownload(fn () => print (DealTimeline::pdf($record)), 'deal-'.$record->id.'-record.pdf')),
            Action::make('buyer')->label('Buyer record')->icon('heroicon-o-user-circle')->color('gray')->modalSubmitAction(false)
                ->visible(fn ($record) => filled($record->buyer_email) && (auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false))
                ->modalContent(fn ($record) => view('filament.buyer-record', BuyerRecord::for((string) $record->buyer_email))),
            Action::make('invoice')->label('Invoice PDF')->icon('heroicon-o-document-text')
                ->visible(fn (Deal $record) => $record->stage === 'closed' && $record->commission_amount !== null)
                ->action(fn (Deal $record) => response()->streamDownload(fn () => print (Invoice::pdf($record)), 'invoice-'.$record->id.'.pdf')),
            Action::make('markSold')->label('Mark island sold')->icon('heroicon-o-check-badge')->requiresConfirmation()
                ->modalDescription('Takes the listing off sale and shows it on the Sold page. Use it for sales, not rentals.')
                ->fillForm(fn (Deal $record) => ['sale_value' => $record->sale_value])
                ->schema([TextInput::make('sale_value')->label('Final price (private, kept on the deal)')->numeric()->minValue(0)->required()])
                ->visible(fn (Deal $record) => $record->stage === 'closed' && $record->island && $record->island->status !== 'sold')
                ->action(function (Deal $record, array $data) {
                    $record->update(['sale_value' => $data['sale_value']]);
                    $record->island->update(['status' => 'sold']);
                    if (app(DraftCaseStudy::class)($record)) {
                        Notification::make()->title('A case study draft is waiting in Pages')->body('Publish it only once the seller agreed.')->success()->send();
                    }
                    if (app(AskBrokerReview::class)($record)) {
                        Notification::make()->title('The buyer was asked to review the broker')->success()->send();
                    }
                }),
            Action::make('askReview')->label('Ask buyer for a review')->icon('heroicon-o-star')->requiresConfirmation()
                ->modalDescription('Emails the buyer once, asking how the broker or owner did. Reviews appear only after you approve them.')
                ->visible(fn (Deal $record) => $record->stage === 'closed' && ! $record->review_asked_at && $record->host_id && $record->buyer_email)
                ->action(fn (Deal $record) => app(AskBrokerReview::class)($record)
                    ? Notification::make()->title('Review request sent')->success()->send()
                    : Notification::make()->title('Not sent: buyer reviews are switched off, or the deal has no buyer email')->warning()->send()),
            Action::make('buyerPage')->label('Buyer page')->icon('heroicon-o-link')->url(fn (Deal $record) => URL::temporarySignedRoute('deal.status', now()->addDays(60), ['deal' => $record->id]))->openUrlInNewTab(),
            MailMessageResource::compose('emailBuyer')->label('Email buyer')->visible(fn (Deal $record) => filled($record->buyer_email))
                ->fillForm(fn (Deal $record) => ['to' => $record->buyer_email, 'subject' => 'Your island enquiry'.($record->island ? ': '.$record->island->getTranslation('title', 'en') : '')]), EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDeals::route('/')];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['island']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['buyer_name', 'buyer_email', 'island.title'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return (string) ('Deal: '.$record->buyer_name);
    }

    /** Opens the list filtered to this record. */
    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return static::getUrl('index', ['search' => (string) ($record->buyer_name)]);
    }
}
