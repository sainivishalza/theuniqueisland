<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Off until the owner has read a few invitations in another language.
        $this->migrator->add('outreach.local_language', false);
    }
};
