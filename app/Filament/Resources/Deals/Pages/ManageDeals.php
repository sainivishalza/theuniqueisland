<?php

namespace App\Filament\Resources\Deals\Pages;

use App\Filament\Resources\Deals\DealResource;
use App\Models\Deal;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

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
        return [CreateAction::make()];
    }
}
