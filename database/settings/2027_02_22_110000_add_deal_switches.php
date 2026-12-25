<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // All off: each of these emails a broker or a buyer by itself.
        $this->migrator->add('panels.intro_slip_auto', false);
        $this->migrator->add('panels.outcome_ask_broker', false);
        $this->migrator->add('panels.outcome_ask_buyer', false);
    }
};
