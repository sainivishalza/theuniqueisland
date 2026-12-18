<?php

namespace App\Support;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/**
 * The single source of truth for the allowed values of an island's fixed-choice fields.
 *
 * Interface: constants (key => label) for forms and views, and `in()` for validation. Adding a new ownership type, amenity or
 * island type is a one-line change here; the website filters, host wizard, host API, importer and admin form all follow.
 */
final class IslandVocab
{
    public const LISTING_TYPES = ['sale' => 'For sale', 'rent' => 'For rent', 'both' => 'Sale and rent'];

    public const STATUSES = [
        'draft' => 'Draft', 'pending' => 'Pending review', 'live' => 'Live', 'paused' => 'Paused',
        'sold' => 'Sold', 'expired' => 'Expired', 'rejected' => 'Rejected',
    ];

    public const ISLAND_TYPES = ['ocean' => 'Ocean', 'lake' => 'Lake', 'river' => 'River', 'atoll' => 'Atoll', 'coastal' => 'Coastal'];

    /** Plain-English name and caution per ownership type, shown on the island page and the story. */
    public const OWNERSHIP_NOTES = [
        'freehold' => ['Freehold', 'You can own the land outright. Check the title with an independent local lawyer.'],
        'torrens_title' => ['Torrens title', 'A government-guaranteed title. Foreign ownership may still be restricted: verify before paying anything.'],
        'tax_declaration' => ['Tax declaration only', 'A tax declaration is not proof of ownership. Treat with caution and seek legal advice.'],
        'leasehold' => ['Leasehold', 'You lease rather than own. Check the lease length and renewal terms.'],
        'corporation' => ['Corporation', 'Held through a company. Foreigners often buy via a locally registered corporation; get legal advice.'],
        'other' => ['Other', 'Ownership structure varies. Ask the host for documents and verify them independently.'],
    ];

    public const OWNERSHIP_TYPES = [
        'freehold' => 'Freehold', 'torrens_title' => 'Torrens title', 'tax_declaration' => 'Tax declaration',
        'leasehold' => 'Leasehold', 'corporation' => 'Corporation', 'other' => 'Other',
    ];

    public const AMENITIES = [
        'power' => 'Power', 'solar' => 'Solar', 'water' => 'Fresh water', 'wifi' => 'Wi-Fi', 'dock' => 'Dock',
        'airstrip' => 'Airstrip', 'villa' => 'Villa', 'staff' => 'Staff quarters', 'boat' => 'Boat',
    ];

    /** @param 'LISTING_TYPES'|'STATUSES'|'ISLAND_TYPES'|'OWNERSHIP_TYPES'|'AMENITIES' $set */
    public static function in(string $set): In
    {
        return Rule::in(array_keys(self::keys($set)));
    }

    /** @return array<string, string> */
    public static function keys(string $set): array
    {
        return constant(self::class.'::'.$set);
    }
}
