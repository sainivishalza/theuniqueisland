<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Nobody pays to list: every plan is free until this is switched off in Admin, System, Panels.
        $this->migrator->add('panels.free_plans', true);
    }
};
