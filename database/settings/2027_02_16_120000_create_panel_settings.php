<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Extra parts of the buyer, host and partner areas, each switched in Admin, System, Panels.
        $this->migrator->add('panels.buyer_wanted_posts', true);
        $this->migrator->add('panels.host_wanted_matches', true);
        $this->migrator->add('panels.partner_profile_edit', true);
        $this->migrator->add('panels.partner_sites', true);
    }
};
