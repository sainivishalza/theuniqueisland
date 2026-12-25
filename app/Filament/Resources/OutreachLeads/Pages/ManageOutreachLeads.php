<?php

namespace App\Filament\Resources\OutreachLeads\Pages;

use App\Filament\Resources\OutreachLeads\OutreachLeadResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ManageOutreachLeads extends ManageRecords
{
    protected static string $resource = OutreachLeadResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'broker' => Tab::make('Brokers')->modifyQueryUsing(fn ($query) => $query->where('kind', 'broker')),
            'lawyer' => Tab::make('Law firms')->modifyQueryUsing(fn ($query) => $query->where('kind', 'lawyer')),
            'replied' => Tab::make('Replied')->modifyQueryUsing(fn ($query) => $query->whereIn('status', ['replied', 'interested'])),
        ];
    }
}
