<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** The same photo on listings of two different hosts: a sign of a copied listing or a scam. Checked every week; the button checks now. */
class DuplicatePhotos extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Duplicate photos';

    protected static string|\UnitEnum|null $navigationGroup = 'Listings';

    protected static ?string $title = 'Same photo on two listings';

    protected string $view = 'filament.pages.duplicate-photos';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'admin', 'moderator']) ?? false;
    }

    public function checkNow(): void
    {
        abort_unless(static::canAccess(), 403);
        Artisan::call('photos:check');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $found = Cache::get('duplicate-photos', ['checked_at' => null, 'pairs' => []]);
        $media = Media::with('model')->whereIn('id', collect($found['pairs'])->flatMap(fn ($p) => [$p['a'], $p['b']])->all())->get()->keyBy('id');
        $pairs = collect($found['pairs'])->map(fn ($p) => ['a' => $media[$p['a']] ?? null, 'b' => $media[$p['b']] ?? null, 'distance' => $p['distance']])->filter(fn ($p) => $p['a'] && $p['b']);

        return ['checkedAt' => $found['checked_at'], 'pairs' => $pairs];
    }
}
