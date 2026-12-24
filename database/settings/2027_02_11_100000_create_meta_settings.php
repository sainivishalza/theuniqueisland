<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Off and empty until the owner connects Facebook and Instagram in Admin.
        $this->migrator->add('meta.enabled', false);
        $this->migrator->add('meta.app_id', null);
        $this->migrator->addEncrypted('meta.app_secret', null);
        $this->migrator->addEncrypted('meta.verify_token', null);
        $this->migrator->add('meta.graph_version', 'v23.0');
        $this->migrator->addEncrypted('meta.user_token', null);
        $this->migrator->add('meta.user_token_expires_at', null);
        $this->migrator->add('meta.page_id', null);
        $this->migrator->add('meta.page_name', null);
        $this->migrator->addEncrypted('meta.page_token', null);
        $this->migrator->add('meta.ig_user_id', null);
        $this->migrator->add('meta.ig_username', null);
    }
};
