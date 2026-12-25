<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The one gentle follow-up to a quiet buyer goes out by itself, unless this is switched off.
        $this->migrator->add('agent.quiet_followup_auto', true);
    }
};
