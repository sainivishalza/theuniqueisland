<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.indexnow', false);
        // Off until wanted: it spends the AI allowance on photos.
        $this->migrator->add('agent.photo_alt', false);
    }
};
