<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.google_verification', null);
        $this->migrator->add('site.bing_verification', null);
        // Everything that sends or posts starts switched off.
        $this->migrator->add('panels.auto_first_reply', false);
        $this->migrator->add('panels.enquiry_telegram', false);
        $this->migrator->add('panels.daily_social_post', false);
    }
};
