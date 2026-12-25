<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Actions\Enquiries\SubmitEnquiry;
use App\Filament\Support\ReadAction;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Support\BuyerRecord;
use App\Support\LeadScore;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(null)->recordAction(ReadAction::NAME)
            ->modifyQueryUsing(fn ($query) => $query->with(['island.host', 'user', 'deal']))
            ->columns([
                TextColumn::make('interest')->label('Interest')->badge()
                    ->state(fn ($record) => ['strong' => 'Hot', 'normal' => 'Warm', 'low' => 'Cold'][app(LeadScore::class)->label($record)])
                    ->color(fn (string $state) => ['Hot' => 'danger', 'Warm' => 'warning'][$state] ?? 'gray')
                    ->tooltip('From the message: phone, offer, details, words about visiting or price. A guide for who to answer first.'),
                TextColumn::make('name')->label('From')->searchable(['name', 'email', 'phone'])->wrap()
                    ->description(fn (Enquiry $r) => implode(' · ', array_filter([$r->email, $r->phone]))),
                TextColumn::make('message')->limit(120)->wrap()->extraCellAttributes(['style' => 'min-width:13rem'])
                    ->description(fn (Enquiry $r) => implode(' · ', array_filter([
                        ['buy' => 'Buy', 'rent' => 'Rent', 'general' => 'General', 'offer' => 'Offer', 'report' => 'Report'][$r->type] ?? $r->type,
                        $r->island?->getTranslation('title', 'en'),
                        $r->offer_amount ? $r->offer_currency.' '.number_format((float) $r->offer_amount) : null,
                        $r->budget_band ? 'Budget: '.(Enquiry::BUDGETS[$r->budget_band] ?? $r->budget_band) : null,
                        $r->buyer_timeline ? 'Buying: '.(Deal::TIMELINES[$r->buyer_timeline] ?? $r->buyer_timeline) : null,
                        $r->funding ? 'Paying: '.(Enquiry::FUNDING[$r->funding] ?? $r->funding) : null,
                    ]))),
                TextColumn::make('status')->badge()->color(fn (string $state) => ['flagged' => 'danger', 'new' => 'warning'][$state] ?? 'gray')->searchable(),
                TextColumn::make('created_at')->label('Sent')->since()->sortable(),
                TextColumn::make('ref')->label('Came from')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->options(['buy' => 'Buy', 'rent' => 'Rent', 'general' => 'General', 'offer' => 'Offers', 'report' => 'Reports about a listing']),
                SelectFilter::make('status')->options(['new' => 'New', 'flagged' => 'Held by the scam screen', 'contacted' => 'Contacted', 'completed' => 'Completed', 'closed' => 'Closed']),
            ])
            ->recordActions([
                ReadAction::make(fn (Enquiry $r) => [
                    'Name' => $r->name, 'Email' => $r->email, 'Phone' => $r->phone, 'Island' => $r->island?->getTranslation('title', 'en'),
                    'Check in' => $r->check_in ? Carbon::parse($r->check_in)->format('j M Y') : null, 'Check out' => $r->check_out ? Carbon::parse($r->check_out)->format('j M Y') : null,
                    'Guests' => $r->guests, 'Offer' => $r->offer_amount ? $r->offer_currency.' '.number_format((float) $r->offer_amount) : null,
                    'Sent on' => $r->created_at?->format('j M Y, H:i').' UTC', 'Message' => $r->message,
                ])->iconButton()->tooltip('Read'),
                Action::make('voice')->label('Voice note')->iconButton()->tooltip('Voice note')->icon('heroicon-o-microphone')->color('gray')->visible(fn (Enquiry $r) => (bool) $r->voice_note)
                    ->modalSubmitAction(false)->modalContent(fn (Enquiry $r) => new HtmlString('<audio controls preload="none" class="w-full" src="'.e(route('admin.voice-note', $r)).'"></audio>')),
                Action::make('whatsapp')->label('WhatsApp')->iconButton()->tooltip('WhatsApp')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                    ->visible(fn ($record) => self::whatsappLink($record) !== null)->url(fn ($record) => self::whatsappLink($record), shouldOpenInNewTab: true),
                Action::make('buyer')->label('Buyer record')->iconButton()->tooltip('Buyer record')->icon('heroicon-o-user-circle')->color('gray')->modalSubmitAction(false)
                    ->visible(fn ($record) => filled($record?->email) && (auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false))
                    ->modalContent(fn ($record) => view('filament.buyer-record', BuyerRecord::for((string) $record->email))),
                Action::make('release')->label('Release to host')->iconButton()->tooltip('Release to host')->icon('heroicon-o-paper-airplane')->color('warning')
                    ->visible(fn (?Enquiry $r) => $r?->status === 'flagged')->requiresConfirmation()
                    ->modalDescription('The scam screen held this message. Release it only if it looks genuine: the host will receive it by email.')
                    ->action(fn (Enquiry $r) => app(SubmitEnquiry::class)->release($r)),
                Action::make('pipeline')->label('Add to pipeline')->iconButton()->tooltip('Add to pipeline')->icon('heroicon-o-banknotes')
                    ->visible(fn (?Enquiry $r) => $r && ! $r->deal && $r->type !== 'report' && $r->status !== 'flagged' && Gate::allows('create', Deal::class))
                    ->action(fn (Enquiry $r) => Deal::fromEnquiry($r))->successNotificationTitle('Added to the pipeline'),
                EditAction::make()->iconButton()->tooltip('Edit'),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** The buyer's number needs its country code (+...) for the link to be safe. */
    private static function whatsappLink($record): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $record?->phone);
        if (! $record?->phone || (! str_starts_with(trim((string) $record->phone), '+') && strlen($digits) < 11)) {
            return null;
        }
        $title = $record->island?->getTranslation('title', 'en');

        return 'https://wa.me/'.$digits.'?text='.rawurlencode('Hello '.$record->name.', thank you for your enquiry'.($title ? ' about '.$title.".\n".route('islands.show', $record->island->slug) : '.'));
    }
}
