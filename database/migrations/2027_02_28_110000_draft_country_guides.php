<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/** Drafts only: the owner reads each one and publishes it in Admin, Pages. Written from the sources each one lists. */
return new class extends Migration
{
    public function up(): void
    {
        $guides = [
            'buying-an-island-in-australia' => ['Buying an island in Australia', json_decode(<<<'JSON'
[{"type": "text", "data": {"text": "General information, not legal advice. Laws change and depend on the exact plot. Ask an independent local lawyer before you pay anything. Checked against the sources below on 26 December 2026."}}, {"type": "heading", "data": {"text": "What the sources say"}}, {"type": "list", "data": {"items": ["Foreign persons generally need foreign investment approval before acquiring residential land, whatever its value.", "Approval to buy vacant residential land generally comes with a condition to build within a set time (four years in the official guidance) instead of holding the land.", "Applications for residential land are generally handled by the Australian Taxation Office."]}}, {"type": "heading", "data": {"text": "Ask your lawyer"}}, {"type": "list", "data": {"items": ["Is this island residential land, or land under other rules (farm, lease from the state, national park)?", "Do I need approval before signing?", "Who holds the title now, and is it registered?", "What can be built, and how close to the water?", "How is the island reached, and where do water and power come from?"]}}, {"type": "heading", "data": {"text": "Sources"}}, {"type": "list", "data": {"items": ["Foreign Investment Review Board, Guidance Note 6, Residential land (version 5): https://foreigninvestment.gov.au/sites/foreigninvestment.gov.au/files/2026-06/guidance-note-6-residential-land-v5.pdf"]}}]
JSON
                , true)],
            'buying-an-island-in-brazil' => ['Buying an island in Brazil', json_decode(<<<'JSON'
[{"type": "text", "data": {"text": "General information, not legal advice. Laws change and depend on the exact plot. Ask an independent local lawyer before you pay anything. Checked against the sources below on 26 December 2026."}}, {"type": "heading", "data": {"text": "What the sources say"}}, {"type": "list", "data": {"items": ["The Constitution (article 20) gives the Union, not private owners, many ocean and coastal islands, except those that hold a municipal seat, and river and lake islands in border zones.", "Coastal strips called terrenos de marinha belong to the Union, including around islands.", "Law 5.709 of 1971 limits how much rural land a foreigner living in Brazil may buy, requires prior consent in areas of national security, and voids purchases that break it."]}}, {"type": "heading", "data": {"text": "Ask your lawyer"}}, {"type": "list", "data": {"items": ["Is this island Union property, and is the seller offering ownership or only a right of occupation or use?", "Does the rural land law apply to me and to this plot?", "Who holds the title now, and is it registered?", "What can be built, and how close to the water?", "How is the island reached, and where do water and power come from?"]}}, {"type": "heading", "data": {"text": "Sources"}}, {"type": "list", "data": {"items": ["Constitution of Brazil: https://www.planalto.gov.br/ccivil_03/constituicao/constituicao.htm", "Law 5.709/1971: https://www.planalto.gov.br/ccivil_03/leis/l5709.htm", "Federal heritage office on terrenos de marinha: https://www.gov.br/gestao/pt-br/terrenos-de-marinha"]}}]
JSON
                , true)],
            'buying-an-island-in-norway' => ['Buying an island in Norway', json_decode(<<<'JSON'
[{"type": "text", "data": {"text": "General information, not legal advice. Laws change and depend on the exact plot. Ask an independent local lawyer before you pay anything. Checked against the sources below on 26 December 2026."}}, {"type": "heading", "data": {"text": "What the sources say"}}, {"type": "list", "data": {"items": ["The Concession Act requires permission to acquire real estate, but the official form service says most properties are exempt.", "The application is due four weeks after the agreement to transfer.", "Some municipalities require the owner to live on the property."]}}, {"type": "heading", "data": {"text": "Ask your lawyer"}}, {"type": "list", "data": {"items": ["Does this property need a concession, or a declaration that it is exempt?", "Is there a residence duty here?", "Is building near the shore restricted on this plot?", "Who holds the title now, and is it registered?", "What can be built, and how close to the water?", "How is the island reached, and where do water and power come from?"]}}, {"type": "heading", "data": {"text": "Sources"}}, {"type": "list", "data": {"items": ["Altinn, application for a concession: https://info.altinn.no/en/forms-overview/agricultural-authority/application-for-a-concession-for-acquisition-of-real-estate/"]}}]
JSON
                , true)],
            'buying-an-island-in-greece' => ['Buying an island in Greece', json_decode(<<<'JSON'
[{"type": "text", "data": {"text": "General information, not legal advice. Laws change and depend on the exact plot. Ask an independent local lawyer before you pay anything. Checked against the sources below on 26 December 2026."}}, {"type": "heading", "data": {"text": "What the sources say"}}, {"type": "list", "data": {"items": ["A professional guide (not an official source) says buyers from outside the EU may not buy land in border regions and military zones without prior approval from the Greek State, under Law 1892/1990.", "Several eastern and northern islands lie in such regions, so check the exact island."]}}, {"type": "heading", "data": {"text": "Ask your lawyer"}}, {"type": "list", "data": {"items": ["Is this island inside a border or military zone?", "Is any further permit needed for a privately owned island?", "Who holds the title now, and is it registered?", "What can be built, and how close to the water?", "How is the island reached, and where do water and power come from?"]}}, {"type": "heading", "data": {"text": "Sources"}}, {"type": "list", "data": {"items": ["Chambers and Partners, Greece real estate guide (secondary source): https://gpg-pdf.chambers.com/view/826355218/382"]}}]
JSON
                , true)],
        ];
        foreach ($guides as $slug => [$title, $blocks]) {
            if (! Page::where('slug', $slug)->exists()) {
                Page::create(['slug' => $slug, 'kind' => 'guide', 'is_published' => false, 'title' => ['en' => $title], 'blocks' => $blocks,
                    'meta_description' => 'What foreign buyers should check before buying an island there, with sources. General information, not legal advice.']);
            }
        }
    }

    public function down(): void {}
};
