<?php

namespace App\Filament\Pages;

use App\Support\BuyerDemand;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Buyer demand by country against the islands we show there, to aim the broker finder where buyers are waiting. */
class BuyerDemandPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?string $navigationLabel = 'Buyer demand';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $title = 'Where buyers are looking';

    protected static ?string $slug = 'buyer-demand';

    protected string $view = 'filament.pages.buyer-demand';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $rows = BuyerDemand::byCountry();

        return ['rows' => $rows, 'max' => max(1, (int) $rows->max('demand'))];
    }
}
