<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Off by default: it sends one buyer's message to more than one host.
        $this->migrator->add('panels.enquiry_similar', false);
    }
};
