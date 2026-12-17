<?php

namespace App\Actions\Islands;

use App\Models\Island;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Changes the order of an island's photos. The first photo is the cover on cards and the island page.
 * Interface: `(island, mediaId, 'up'|'down'|'cover')`. Moving past either end does nothing.
 */
class OrderIslandPhotos
{
    public function __invoke(Island $island, int $mediaId, string $move): void
    {
        $ids = $island->media()->where('collection_name', 'photos')->orderBy('order_column')->orderBy('id')->pluck('id')->all();
        $from = array_search($mediaId, $ids, true);

        if ($from === false) {
            return;
        }

        $to = match ($move) {
            'up' => max(0, $from - 1),
            'down' => min(count($ids) - 1, $from + 1),
            default => 0,
        };

        array_splice($ids, $to, 0, array_splice($ids, $from, 1));
        Media::setNewOrder($ids);
    }
}
