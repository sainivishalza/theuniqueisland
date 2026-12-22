<?php

namespace App\Support;

use App\Models\Host;
use App\Models\Island;
use Illuminate\Support\Collection;

/** What a broker's listings still lack: a price, a map position or photos. */
class MissingDetails
{
    /** @return Collection<int, array{island: Island, missing: array<int, string>}> */
    public static function for(Host $host): Collection
    {
        return $host->islands()->whereIn('status', ['live', 'draft', 'paused'])->with('media')->orderBy('id')->get()->map(fn (Island $i) => ['island' => $i, 'missing' => array_keys(array_filter([
            'price' => ! $i->sale_price && ! $i->rent_price_night,
            'map position' => $i->lat === null,
            'photos' => $i->media->where('collection_name', 'photos')->isEmpty(),
        ]))])->filter(fn (array $row) => $row['missing'] !== [])->values();
    }
}
