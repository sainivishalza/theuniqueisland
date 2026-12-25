<?php

namespace App\Actions\Deals;

use App\Models\Deal;
use App\Models\Page;
use Illuminate\Support\Str;

/**
 * After a sale, a short case study waits in Admin, Pages as an unpublished news post, built only from facts on the listing and the deal:
 * where the island is, its size and type, how long it was listed, and how the buyer found it. No names and no price.
 * The owner publishes it only once the seller (and buyer, if named) agreed. Interface: `(deal) -> ?Page`, at most one per island.
 */
class DraftCaseStudy
{
    public function __invoke(Deal $deal): ?Page
    {
        $island = $deal->island;
        if (! $island) {
            return null;
        }
        $slug = 'sold-'.Str::limit($island->slug, 100, '');
        if (Page::where('slug', $slug)->exists()) {
            return null;
        }
        $title = $island->getTranslation('title', 'en');
        $place = trim(implode(', ', array_filter([$island->region, $island->country?->name])));
        $days = $island->published_at ? (int) $island->published_at->diffInDays(now()) : null;
        $facts = array_values(array_filter([
            $place ? 'Where: '.$place.'.' : null,
            $island->area_ha ? 'Size: '.rtrim(rtrim(number_format((float) $island->area_ha, 2), '0'), '.').' hectares.' : null,
            $days !== null ? 'Listed on The Unique Island for '.$days.' days before the sale.' : null,
            $deal->enquiry?->ref ? 'The buyer found it through: '.$deal->enquiry->ref.'.' : 'The buyer found it on The Unique Island.',
            'The buyer used their own independent lawyer, and no money passed through the site.',
        ]));

        return Page::create([
            'slug' => $slug, 'kind' => 'news', 'is_published' => false,
            'title' => ['en' => $title.' has found its new owner'],
            'meta_title' => $title.' sold through The Unique Island',
            'meta_description' => 'How '.$title.($place ? ' in '.$place : '').' was sold through The Unique Island.',
            'blocks' => [
                ['type' => 'text', 'data' => ['text' => 'DRAFT: get the seller\'s agreement before you publish, and add their words if they want to share them. Delete this line before publishing.']],
                ['type' => 'text', 'data' => ['text' => $title.' has been sold.']],
                ['type' => 'list', 'data' => ['items' => $facts]],
                ['type' => 'text', 'data' => ['text' => 'Looking for an island like this? Tell us what you want on the island wanted board, or browse the islands for sale.']],
            ],
        ]);
    }
}
