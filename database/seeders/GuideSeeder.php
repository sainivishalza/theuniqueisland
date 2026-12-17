<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class GuideSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->guides() as $guide) {
            Page::updateOrCreate(['slug' => $guide['slug']], [
                'title' => ['en' => $guide['title']], 'kind' => 'guide', 'is_published' => true,
                'meta_title' => $guide['title'], 'meta_description' => $guide['summary'], 'blocks' => $this->toBuilder($guide['blocks']),
            ]);
        }
    }

    /** Converts the compact seed format to the Filament Builder shape: [type, data]. */
    private function toBuilder(array $blocks): array
    {
        return array_map(function (array $b) {
            $type = $b['type'];
            unset($b['type']);

            return ['type' => $type, 'data' => $b];
        }, $blocks);
    }

    private function guides(): array
    {
        return [
            [
                'slug' => 'buying-an-island-in-the-philippines', 'title' => 'Buying an island in the Philippines',
                'summary' => 'How ownership works for foreigners, which title types to trust, and what to check first.',
                'blocks' => [
                    ['type' => 'text', 'text' => 'The Philippines has thousands of islands, and many are offered for sale. Ownership rules are strict, so understanding them first protects you from the most common mistakes.'],
                    ['type' => 'heading', 'text' => 'Can foreigners own land?'],
                    ['type' => 'text', 'text' => 'In general, the Philippine Constitution reserves ownership of land for Filipino citizens and for corporations that are at least 60 percent Filipino-owned. Foreign nationals therefore usually lease land long term, or invest through a locally registered corporation. The exact terms change over time, so take advice from a Philippine lawyer before any commitment.'],
                    ['type' => 'heading', 'text' => 'Title types you will see'],
                    ['type' => 'list', 'items' => [
                        'Torrens title (TCT or OCT): a government-registered title and the strongest form of evidence of ownership.',
                        'Tax declaration: shows who pays property tax, but it is not proof of ownership. Treat it with caution.',
                        'Lease: you pay to use the land for a set period. Check the length, renewal terms and whether the lessor can actually grant it.',
                    ]],
                    ['type' => 'heading', 'text' => 'Due-diligence checklist'],
                    ['type' => 'list', 'items' => [
                        'Get a certified true copy of the title from the Registry of Deeds and confirm the seller is the registered owner.',
                        'Check the island on the ground and on official survey records. Boundaries and area should match.',
                        'Ask whether the island is protected, forest or foreshore land, or subject to environmental restrictions.',
                        'Confirm local government permits, unpaid taxes and any liens or disputes.',
                        'Use an independent lawyer, not one introduced by the seller.',
                        'Never pay a deposit before verifying the title, and never pay in cash.',
                    ]],
                ],
            ],
            [
                'slug' => 'island-due-diligence-checklist', 'title' => 'Island due-diligence checklist',
                'summary' => 'A country-neutral checklist to run before you pay for any island.',
                'blocks' => [
                    ['type' => 'text', 'text' => 'Whatever the country, the same questions apply before you commit money to an island purchase.'],
                    ['type' => 'list', 'items' => [
                        'Verify ownership documents with the official land registry.',
                        'Confirm what a foreign buyer is legally allowed to hold in that country.',
                        'Check access, water, power and the cost of getting materials and staff there.',
                        'Understand taxes, transfer fees and ongoing costs.',
                        'Visit in person and ask for references from other owners.',
                    ]],
                ],
            ],
            [
                'slug' => 'renting-a-private-island-tips', 'title' => 'Tips for renting a private island',
                'summary' => 'What to ask a host before you book a week on your own island.',
                'blocks' => [
                    ['type' => 'text', 'text' => 'Renting an island is a great way to try the lifestyle. A few questions up front avoid surprises.'],
                    ['type' => 'list', 'items' => [
                        'How do you reach the island, and is transfer included?',
                        'Is there staff, power, fresh water and a reliable connection?',
                        'What is the cancellation policy and the minimum stay?',
                        'Is food, fuel or boat use extra?',
                    ]],
                ],
            ],
        ];
    }
}
