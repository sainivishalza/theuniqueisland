<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The Verified badge needs a partner lawyer's confirmation. Online ID checks are off and empty until the owner adds a provider's keys.
        $this->migrator->add('verification.needs_lawyer', true);
        $this->migrator->add('verification.id_enabled', false);
        $this->migrator->add('verification.id_provider', 'sumsub');
        $this->migrator->addEncrypted('verification.sumsub_app_token', null);
        $this->migrator->addEncrypted('verification.sumsub_secret', null);
        $this->migrator->add('verification.sumsub_level', 'basic-kyc-level');
        $this->migrator->addEncrypted('verification.onfido_api_token', null);
        $this->migrator->add('verification.onfido_workflow_id', null);
        $this->migrator->add('verification.onfido_region', 'eu');
        $this->migrator->addEncrypted('verification.webhook_secret', null);
    }
};
