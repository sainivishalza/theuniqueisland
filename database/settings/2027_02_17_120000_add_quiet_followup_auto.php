<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The one gentle follow-up to a quiet buyer goes out by itself, unless this is switched off.
        $this->migrator->add('agent.quiet_followup_auto', true);
        // When an island sells, people still waiting on it hear about similar islands, once.
        $this->migrator->add('agent.sold_alternatives', true);
    }
};
