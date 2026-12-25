<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.push_alerts', false);
        $this->migrator->add('integrations.push_public_key', null);
        $this->migrator->addEncrypted('integrations.push_private_key', null);
    }
};
