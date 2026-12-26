<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('panels.follow_up_series', false);
        $this->migrator->add('panels.weekly_newsletter_draft', false);
    }
};
