<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('site.mail_templates', function ($saved): array {
            $templates = json_decode((string) json_encode($saved), true);
            $link = "\n\nAnswer with one click:\n{permission_link}";
            foreach ([0, 1, 2] as $n) {
                if (isset($templates[$n]) && ! str_contains($templates[$n]['body'], '{permission_link}')) {
                    $templates[$n]['body'] = str_replace("\n\nKind regards", $link."\n\nKind regards", $templates[$n]['body']);
                }
            }
            if (isset($templates[1])) {
                $templates[1]['use'] = 'followup';
            }
            $templates[] = ['name' => '11. Monthly check: still available?', 'subject' => 'Are your islands still available?', 'with_islands' => true, 'use' => 'monthly',
                'body' => "Hello {name},\n\nOur monthly check so buyers see correct information. Please confirm that the islands below are still available at the listed prices, or tell us what changed:\n{permission_link}\n\nKind regards\n{sender}\nThe Unique Island\nhttps://www.theuniqueisland.com\ninfo@theuniqueisland.com"];

            return $templates;
        });
        $this->migrator->add('site.agreement_terms', implode("\n", [
            'This agreement is between The Unique Island (theuniqueisland.com) and {company}.',
            'The Unique Island lists the islands of {company} and introduces interested buyers and renters.',
            'Sale: {company} pays {sale} % of the sale price for a buyer we introduced, within 30 days of completion.',
            'Rental: {company} pays {rent} % of each booking we introduced, within 30 days of receiving payment.',
            'A buyer or renter we introduced stays our introduction for 12 months.',
            'Nothing is payable if there is no sale or booking.',
            '{company} confirms it may offer these islands and share the photos and details.',
            'Either side may end this agreement by email. Commission on introductions made before that date remains payable.',
        ]));
    }
};
