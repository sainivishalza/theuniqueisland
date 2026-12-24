<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Public answers wait for the owner's approval before they appear on the site.
        $this->migrator->add('agent.qa_needs_approval', true);
    }
};
