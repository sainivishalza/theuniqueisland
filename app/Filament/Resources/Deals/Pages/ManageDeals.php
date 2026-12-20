<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Exports\Lists;
use App\Filament\Resources\Deals\DealResource;
use App\Models\Deal;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Maatwebsite\Excel\Facades\Excel;

class ManageDeals extends ManageRecords
{
    protected static string $resource = DealResource::class;

    /** Commission on closed deals, kept apart by currency. */
    public function getSubheading(): ?string
    {
        $totals = Deal::where('stage', 'closed')->whereNotNull('commission_amount')->selectRaw('currency, sum(commission_amount) as total')->groupBy('currency')->pluck('total', 'currency');

        return $totals->isEmpty() ? null : 'Commission on closed deals: '.$totals->map(fn ($total, $currency) => $currency.' '.number_format((float) $total, 2))->implode(' · ');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label('Export to Excel')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->visible(fn () => auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false)
                ->action(fn () => Excel::download(Lists::deals(), 'deals-'.now()->format('Ymd').'.xlsx')), CreateAction::make()];
    }
}
