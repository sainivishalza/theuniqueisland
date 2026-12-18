<?php

namespace App\Actions\Tours;

use App\Models\Island;
use App\Models\IslandPanorama;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Adds one 360 photo to an island, at the end of the tour. The file itself was already checked by `EquirectangularImage`.
 * Interface: `(island, file, label) -> IslandPanorama`. Refuses a ninth photo.
 */
class AddPanorama
{
    public function __invoke(Island $island, UploadedFile $file, string $label): IslandPanorama
    {
        if ($island->panoramas()->count() >= IslandPanorama::MAX_PER_ISLAND) {
            throw ValidationException::withMessages(['image' => 'An island can have at most '.IslandPanorama::MAX_PER_ISLAND.' 360 photos.']);
        }

        $panorama = $island->panoramas()->create(['label' => trim($label), 'sort' => (int) $island->panoramas()->max('sort') + 1]);
        $panorama->addMedia($file)->toMediaCollection('panorama');

        return $panorama;
    }
}
