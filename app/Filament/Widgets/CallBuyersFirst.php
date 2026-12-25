<?php

namespace App\Filament\Widgets;

use App\Support\HotBuyers;
use Filament\Widgets\Widget;

/** The buyers to phone first: serious enquiries, call-backs and viewings that wait, and deals with a ready buyer, hottest at the top. */
class CallBuyersFirst extends Widget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.call-buyers-first';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['rows' => HotBuyers::list()];
    }
}
