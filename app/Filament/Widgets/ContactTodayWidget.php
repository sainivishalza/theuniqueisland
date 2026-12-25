<?php

namespace App\Filament\Widgets;

use App\Support\ContactToday;
use Filament\Widgets\Widget;

/** The rest of today's follow-ups, after the buyers to call: quiet deals, brokers and firms who answered, owners asking for a valuation. */
class ContactTodayWidget extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.contact-today';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['rows' => ContactToday::list()];
    }
}
