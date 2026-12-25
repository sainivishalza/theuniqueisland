<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.morning_telegram', false);
        $this->migrator->add('integrations.telegram_owner_chat', null);
    }
};
