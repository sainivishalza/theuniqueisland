<?php

namespace App\Console\Commands;

use App\Support\PhotoFingerprint;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Weekly: fingerprints new listing photos, then lists the same photo used on listings of two different hosts (Admin, Listings, Duplicate photos). */
class CheckPhotos extends Command
{
    protected $signature = 'photos:check';

    protected $description = 'Fingerprint listing photos and find the same photo on listings of different hosts';

    public function handle(): int
    {
        $added = PhotoFingerprint::fillMissing(2000);
        $pairs = PhotoFingerprint::duplicates()->map(fn ($p) => ['a' => $p['a']->id, 'b' => $p['b']->id, 'distance' => $p['distance']])->all();
        Cache::put('duplicate-photos', ['checked_at' => now()->toDateTimeString(), 'pairs' => $pairs], now()->addDays(10));
        $this->info($added.' photo(s) fingerprinted, '.count($pairs).' duplicate pair(s).');

        return self::SUCCESS;
    }
}
