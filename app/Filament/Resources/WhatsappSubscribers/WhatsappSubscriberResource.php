<?php

namespace App\Filament\Resources\WhatsappSubscribers;

use App\Filament\Resources\WhatsappSubscribers\Pages\ManageWhatsappSubscribers;
use App\Models\WhatsappSubscriber;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** People who asked for new islands on WhatsApp. Only confirmed numbers that have not replied STOP get the weekly message. */
class WhatsappSubscriberResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $model = WhatsappSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?string $navigationLabel = 'WhatsApp island alerts';

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('phone')->searchable(),
                TextColumn::make('locale')->label('Language'),
                TextColumn::make('confirmed_at')->label('Confirmed')->since()->placeholder('Not yet'),
                TextColumn::make('unsubscribed_at')->label('Stopped')->since()->placeholder('-'),
                TextColumn::make('created_at')->label('Signed up')->dateTime()->sortable(),
            ])
            ->filters([TernaryFilter::make('active')->label('Getting messages')->queries(
                true: fn (Builder $query) => $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at'),
                false: fn (Builder $query) => $query->where(fn ($inner) => $inner->whereNull('confirmed_at')->orWhereNotNull('unsubscribed_at')),
            )])
            ->recordActions([DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageWhatsappSubscribers::route('/')];
    }
}
