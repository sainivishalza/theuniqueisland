<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Both write to the owner only.
        $this->migrator->add('agent.ai_down_alert', true);
        $this->migrator->add('agent.faq_ideas', true);
    }
};
