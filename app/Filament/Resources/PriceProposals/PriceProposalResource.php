<?php

namespace App\Filament\Resources\PriceProposals;

use App\Filament\Resources\PriceProposals\Pages\ManagePriceProposals;
use App\Models\PriceProposal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PriceProposalResource extends Resource
{
    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $model = PriceProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $navigationLabel = 'Price changes';

    protected static ?string $modelLabel = 'price change';

    public static function getNavigationBadge(): ?string
    {
        return (string) PriceProposal::where('status', 'waiting')->count() ?: null;
    }

    public static function table(Table $table): Table
    {
        $money = fn (PriceProposal $r, ?string $value) => $value === null ? 'none' : $r->currency.' '.number_format((float) $value);

        return $table->modifyQueryUsing(fn ($query) => $query->with(['island', 'host']))->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('island.title')->label('Island'),
                TextColumn::make('host.display_name')->label('Broker'),
                TextColumn::make('old_price')->label('Now')->state(fn (PriceProposal $r) => $money($r, $r->old_price)),
                TextColumn::make('new_price')->label('Proposed')->state(fn (PriceProposal $r) => $money($r, $r->new_price))->weight('bold'),
                TextColumn::make('status')->badge()->color(fn (string $state) => ['waiting' => 'warning', 'approved' => 'success'][$state] ?? 'gray'),
                TextColumn::make('created_at')->label('Sent')->date(),
            ])
            ->recordActions([
                Action::make('approve')->icon('heroicon-o-check')->color('success')->requiresConfirmation()
                    ->visible(fn (PriceProposal $r) => $r->status === 'waiting')->action(fn (PriceProposal $r) => $r->approve()),
                Action::make('reject')->icon('heroicon-o-x-mark')->color('gray')
                    ->visible(fn (PriceProposal $r) => $r->status === 'waiting')->action(fn (PriceProposal $r) => $r->update(['status' => 'rejected'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePriceProposals::route('/')];
    }
}
