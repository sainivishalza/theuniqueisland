<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Start from whatever the server's settings say today, so nothing changes until the owner saves the screen.
        $this->migrator->add('agent.enabled', (bool) config('agent.enabled', false));
        $this->migrator->add('agent.alert_email', config('agent.alert_email'));
        $this->migrator->add('agent.batch', (int) config('agent.batch', 5));
        $this->migrator->add('agent.handoff_on_judgement', true);
        $this->migrator->add('agent.chat_enabled', (bool) config('agent.chat_enabled', false));
        $this->migrator->add('agent.chat_max_messages', (int) config('agent.chat_max_messages', 12));
        $this->migrator->add('agent.chat_daily_limit', (int) config('agent.chat_daily_limit', 30));
        $this->migrator->add('agent.outreach_enabled', true);
        $this->migrator->add('agent.outreach_per_day', (int) config('agent.outreach_per_day', 20));
    }
};
