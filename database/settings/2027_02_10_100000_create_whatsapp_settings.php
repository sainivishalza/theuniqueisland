<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Off and empty until the owner connects WhatsApp in Admin.
        $this->migrator->add('whatsapp.enabled', false);
        $this->migrator->add('whatsapp.phone_number_id', null);
        $this->migrator->add('whatsapp.business_account_id', null);
        $this->migrator->addEncrypted('whatsapp.access_token', null);
        $this->migrator->addEncrypted('whatsapp.verify_token', null);
        $this->migrator->addEncrypted('whatsapp.app_secret', null);
        $this->migrator->add('whatsapp.graph_version', 'v23.0');
    }
};
