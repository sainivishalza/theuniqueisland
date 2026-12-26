<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    private const OWNER_SEARCHES = ['"private island for sale by owner"', '"island for sale by owner"', '"we are selling our island"', '"our private island is for sale"'];

    public function up(): void
    {
        // Brokers bring listings, so the finder looks for them first; law firms can be switched back on in Admin.
        $this->migrator->add('outreach.find_lawyers', false);
        // Owners selling their own island. Only a business-style address on their own site is ever kept.
        $this->migrator->update('outreach.broker_searches', fn ($searches) => array_values(array_unique(array_merge(self::OWNER_SEARCHES, (array) $searches))));
    }
};
