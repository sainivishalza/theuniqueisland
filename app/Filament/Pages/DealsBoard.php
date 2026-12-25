<?php

namespace App\Filament\Pages;

use App\Models\Deal;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Every open deal as a card in its stage's column. Move a card one stage forward or back with its arrows. */
class DealsBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?string $navigationLabel = 'Deals board';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $title = 'Deals board';

    protected string $view = 'filament.pages.deals-board';

    public const COLUMNS = ['lead', 'viewing', 'offer', 'contract', 'closed'];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin']) ?? false;
    }

    public function move(int $dealId, string $direction): void
    {
        abort_unless(static::canAccess(), 403);
        $deal = Deal::findOrFail($dealId);
        $at = array_search($deal->stage, self::COLUMNS, true);
        $to = self::COLUMNS[$at === false ? 0 : max(0, min(count(self::COLUMNS) - 1, $at + ($direction === 'forward' ? 1 : -1)))];
        if ($to !== $deal->stage) {
            $deal->update(['stage' => $to]);
            Notification::make()->title($deal->buyer_name.' moved to '.Deal::STAGES[$to])->success()->send();
        }
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $deals = Deal::whereIn('stage', self::COLUMNS)->where(fn ($q) => $q->where('stage', '!=', 'closed')->orWhere('updated_at', '>=', now()->subDays(30)))
            ->with(['island:id,title,slug', 'host:id,display_name'])->latest('updated_at')->limit(300)->get()->groupBy('stage');

        return ['columns' => collect(self::COLUMNS)->mapWithKeys(fn ($stage) => [$stage => $deals->get($stage, collect())])];
    }
}
