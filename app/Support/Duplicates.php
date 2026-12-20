<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Str;

/** Listings that look like the same island: same country and name, or the same map point to about 100 metres. */
class Duplicates
{
    /** @return array<int, int> ids */
    public static function ids(): array
    {
        $islands = Island::get(['id', 'title', 'country_code', 'lat', 'lng']);
        $name = fn (Island $i) => $i->country_code.'|'.preg_replace('/\b(island|isle|private|cay|the)\b|[^a-z0-9]/', '', Str::lower(Str::ascii($i->getTranslation('title', 'en'))));
        $point = fn (Island $i) => $i->lat === null || $i->lng === null ? 'none-'.$i->id : round((float) $i->lat, 3).','.round((float) $i->lng, 3);

        return collect([$name, $point])->flatMap(fn ($key) => $islands->groupBy($key)->filter(fn ($group) => $group->count() > 1)->flatten(1)->pluck('id'))->unique()->values()->all();
    }
}
