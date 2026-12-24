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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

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
                TextColumn::make('island.title')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('type')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('check_in')
                    ->date()
                    ->sortable(),
                TextColumn::make('check_out')
                    ->date()
                    ->sortable(),
                TextColumn::make('guests')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('ref')->label('Came from')->toggleable(),
                TextColumn::make('status')->badge()->color(fn (string $state) => $state === 'flagged' ? 'danger' : 'gray')
                    ->searchable(),
                TextColumn::make('offer_amount')->label('Offer')->state(fn (Enquiry $r) => $r->offer_amount ? $r->offer_currency.' '.number_format((float) $r->offer_amount) : null)->placeholder('')->toggleable(),
                TextColumn::make('message')->limit(120)->wrap()->extraCellAttributes(['style' => 'min-width:18rem'])->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                ]),
                Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                    ->visible(fn ($record) => self::whatsappLink($record) !== null)->url(fn ($record) => self::whatsappLink($record), shouldOpenInNewTab: true),
                Action::make('buyer')->label('Buyer record')->icon('heroicon-o-user-circle')->color('gray')->modalSubmitAction(false)
                    ->visible(fn ($record) => filled($record->email) && (auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false))
                    ->modalContent(fn ($record) => view('filament.buyer-record', BuyerRecord::for((string) $record->email))),
                Action::make('release')->label('Release to host')->icon('heroicon-o-paper-airplane')->color('warning')
                    ->visible(fn (Enquiry $r) => $r->status === 'flagged')->requiresConfirmation()
                    ->modalDescription('The scam screen held this message. Release it only if it looks genuine: the host will receive it by email.')
                    ->action(fn (Enquiry $r) => app(SubmitEnquiry::class)->release($r)),
                Action::make('pipeline')->label('Add to pipeline')->icon('heroicon-o-banknotes')
                    ->visible(fn (Enquiry $r) => ! $r->deal && $r->type !== 'report' && $r->status !== 'flagged' && Gate::allows('create', Deal::class))
                    ->action(fn (Enquiry $r) => Deal::fromEnquiry($r))->successNotificationTitle('Added to the pipeline'),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** The buyer's number needs its country code (+...) for the link to be safe. */
    private static function whatsappLink($record): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $record->phone);
        if (! $record->phone || (! str_starts_with(trim((string) $record->phone), '+') && strlen($digits) < 11)) {
            return null;
        }
        $title = $record->island?->getTranslation('title', 'en');

        return 'https://wa.me/'.$digits.'?text='.rawurlencode('Hello '.$record->name.', thank you for your enquiry'.($title ? ' about '.$title.".\n".route('islands.show', $record->island->slug) : '.'));
    }
}
