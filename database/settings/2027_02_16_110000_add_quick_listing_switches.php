<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The two-minute listing link in broker invitations, and the dashboard sign-in link a broker gets after their first island.
        $this->migrator->add('outreach.quick_listing_enabled', true);
        $this->migrator->add('outreach.quick_listing_signin', true);
    }
};
