<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The broker and lawyer finder. It needs a search service key, pasted in Admin, before it can look anything up.
        $this->migrator->add('outreach.finder_enabled', true);
        $this->migrator->add('outreach.auto_send', true);
        $this->migrator->add('outreach.search_provider', 'serper');
        $this->migrator->addEncrypted('outreach.search_api_key', null);
        $this->migrator->add('outreach.broker_searches', [
            'private island for sale broker', 'island real estate agency', 'islands for sale listings', 'private island sales specialist',
            'island for sale caribbean broker', 'island for sale philippines', 'island for sale fiji', 'island for sale canada', 'island for sale greece',
            'island for sale indonesia', 'island for sale belize', 'island for sale panama', 'island for sale scotland', 'island for sale sweden',
        ]);
        $this->migrator->add('outreach.lawyer_searches', [
            'property and immigration lawyer {country}', 'law firm {country} real estate immigration company formation', 'foreign buyer property lawyer {country}',
        ]);
        $this->migrator->add('outreach.searches_per_run', 4);
        $this->migrator->add('outreach.sites_per_run', 12);
        $this->migrator->add('outreach.followup_days', 7);
    }
};
