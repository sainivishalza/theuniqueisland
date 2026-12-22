<?php

namespace App\Support;

/** Which islands the signed-in person has saved, read once per request. */
class Favourites
{
    public static function has(int $islandId): bool
    {
        // Kept on the request itself, so it never outlives the page being built.
        $ids = request()->attributes->get('favourite-ids');
        if ($ids === null) {
            $ids = auth()->check() ? auth()->user()->favourites()->pluck('islands.id')->all() : [];
            request()->attributes->set('favourite-ids', $ids);
        }

        return in_array($islandId, $ids, true);
    }
}
