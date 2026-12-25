<?php

namespace App\Filament\Pages;

use App\Support\SiteChecks as Checks;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Security settings and the mail domain's SPF, DKIM and DMARC records, checked when the page opens. The same checks are emailed every Monday when the weekly security check is on. */
class SiteChecks extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Site checks';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $title = 'Site checks';

    protected string $view = 'filament.pages.site-checks';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $checks = app(Checks::class);

        return ['security' => $checks->security(), 'mail' => $checks->mail()];
    }
}
