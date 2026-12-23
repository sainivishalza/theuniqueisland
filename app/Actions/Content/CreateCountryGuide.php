<?php

namespace App\Actions\Content;

use App\Models\Country;
use App\Models\Page;
use Illuminate\Support\Str;

/**
 * An empty country guide for a lawyer to fill in. It is created UNPUBLISHED and every section says it is not written yet,
 * so nothing about any country's law appears on the site until a person has written and published it.
 */
class CreateCountryGuide
{
    public const SECTIONS = ['Who may own or lease', 'Types of title', 'How a purchase works', 'Taxes and fees', 'Permits and protected areas', 'Common risks', 'Who to talk to'];

    public function __invoke(Country $country): Page
    {
        $slug = 'guide-'.Str::slug($country->getRawOriginal('name'));
        $blocks = [['type' => 'text', 'data' => ['text' => 'Not legal advice. Checked by: (lawyer name and date).']]];

        foreach (self::SECTIONS as $section) {
            $blocks[] = ['type' => 'heading', 'data' => ['text' => $section]];
            $blocks[] = ['type' => 'text', 'data' => ['text' => 'To be written by a lawyer.']];
        }

        return Page::firstOrCreate(['slug' => $slug], ['title' => ['en' => 'Buying an island in '.$country->getRawOriginal('name')], 'kind' => 'guide', 'is_published' => false, 'blocks' => $blocks]);
    }
}
