<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/** Drafts only: the owner reads each one and publishes it in Admin, Pages. Written from the sources each one lists. */
return new class extends Migration
{
    public function up(): void
    {
        $guides = [
            'buying-an-island-in-panama' => ['Buying an island in Panama', json_decode(<<<'JSON'
[{"type": "text", "data": {"text": "General information, not legal advice. Laws change and depend on the exact plot. Ask an independent local lawyer before you pay anything. Checked against the sources below on 26 December 2026."}}, {"type": "heading", "data": {"text": "What the sources say"}}, {"type": "list", "data": {"items": ["A reproduction of the Constitution (not an official government copy) indicates that foreigners, and companies with foreign capital, may not acquire land within 10 km of the border (article 291).", "The same text indicates that island territory may be transferred only for specific national development purposes and under conditions (article 291).", "These two points were read as a summary, not word for word. Have your lawyer confirm them on the official text."]}}, {"type": "heading", "data": {"text": "Ask your lawyer"}}, {"type": "list", "data": {"items": ["Can this island be owned at all, or only held under a concession or right of possession?", "Is it within 10 km of a border?", "Who holds the title now, and is it registered?", "What can be built, and how close to the water?", "How is the island reached, and where do water and power come from?"]}}, {"type": "heading", "data": {"text": "Sources"}}, {"type": "list", "data": {"items": ["Constitute Project, Constitution of Panama (secondary source): https://www.constituteproject.org/constitution/Panama_2004"]}}]
JSON
                , true)],
            'buying-an-island-in-the-united-states' => ['Buying an island in the United States', json_decode(<<<'JSON'
[{"type": "text", "data": {"text": "General information, not legal advice. Laws change and depend on the exact plot. Ask an independent local lawyer before you pay anything. Checked against the sources below on 26 December 2026."}}, {"type": "heading", "data": {"text": "What the sources say"}}, {"type": "list", "data": {"items": ["The Committee on Foreign Investment in the United States (CFIUS) can review certain real estate transactions by foreign persons, under 31 CFR Part 802. Ask whether your island is covered.", "When a foreign person later sells US real estate, tax is generally withheld from the price (15% in general, with lower or no withholding in some home purchases).", "State laws can add their own limits, for example on farm land. These were not checked here."]}}, {"type": "heading", "data": {"text": "Ask your lawyer"}}, {"type": "list", "data": {"items": ["Does Part 802 cover this location?", "Does this state limit foreign ownership of this kind of land?", "Who holds the title now, and is it registered?", "What can be built, and how close to the water?", "How is the island reached, and where do water and power come from?"]}}, {"type": "heading", "data": {"text": "Sources"}}, {"type": "list", "data": {"items": ["CFIUS, laws and guidance: https://www.cfius.gov/resources/laws-and-guidance/", "Internal Revenue Service, FIRPTA withholding: https://www.irs.gov/individuals/international-taxpayers/firpta-withholding"]}}]
JSON
                , true)],
        ];
        foreach ($guides as $slug => [$title, $blocks]) {
            if (! Page::where('slug', $slug)->exists()) {
                Page::create(['slug' => $slug, 'kind' => 'guide', 'is_published' => false, 'title' => ['en' => $title], 'blocks' => $blocks,
                    'meta_description' => 'What foreign buyers should check before buying an island there, with sources. General information, not legal advice.']);
            }
        }

        // The shoreline rule for the Norway draft, only while the owner has not published it.
        $norway = Page::where('slug', 'buying-an-island-in-norway')->where('is_published', false)->first();
        if ($norway && ! str_contains(json_encode($norway->blocks), 'shoreline')) {
            $norway->update(['blocks' => [...$norway->blocks, ...json_decode(<<<'JSON'
[{"type": "heading", "data": {"text": "Building near the sea"}}, {"type": "list", "data": {"items": ["The Planning and Building Act, section 1-8, generally bars new projects closer than 100 metres to the shoreline, measured at ordinary high tide. Local plans can set other building lines, and some farm, fishing and sea traffic buildings are excepted.", "Source: https://lovdata.no/dokument/NLE/lov/2008-06-27-71/%C2%A71-8"]}}]
JSON
                , true)]]);
        }
    }

    public function down(): void {}
};
