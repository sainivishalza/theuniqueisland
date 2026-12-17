<?php

namespace App\Actions\Islands;

use App\Http\Controllers\Host\IslandWizardController;
use App\Models\Island;

/** What is still missing before an island can be submitted for review. Shared by the wizard and the host API. */
class IslandReadiness
{
    /** @return array<int, string> */
    public function __invoke(Island $island): array
    {
        $p = [];
        $title = $island->getTranslation('title', 'en');
        if ($title === '' || $title === 'Untitled island') {
            $p[] = 'Add a title (step 1).';
        }
        foreach (['country_code' => 'a country', 'lat' => 'a map pin', 'area_ha' => 'the area', 'ownership_type' => 'the ownership type', 'island_type' => 'the island type'] as $f => $label) {
            if ($island->{$f} === null || $island->{$f} === '') {
                $p[] = "Add {$label}.";
            }
        }
        if (strlen((string) $island->getTranslation('description', 'en')) < 100) {
            $p[] = 'Write a description of at least 100 characters (step 5).';
        }
        if ($island->getMedia('photos')->count() < IslandWizardController::MIN_PHOTOS) {
            $p[] = 'Upload at least '.IslandWizardController::MIN_PHOTOS.' photos (step 3).';
        }
        if (in_array($island->listing_type, ['sale', 'both'], true) && ! $island->sale_price) {
            $p[] = 'Set a sale price (step 4).';
        }
        if (in_array($island->listing_type, ['rent', 'both'], true) && ! $island->rent_price_night) {
            $p[] = 'Set a nightly rent price (step 4).';
        }

        return $p;
    }
}
