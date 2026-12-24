<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The agent's extra helpers, each switched on or off in Admin, System, AI agent settings. None of them sends anything by itself.
        $this->migrator->add('agent.spam_filter', true);
        $this->migrator->add('agent.learn_from_edits', true);
        $this->migrator->add('agent.match_buyers', true);
        $this->migrator->add('agent.quiet_followup', true);
        $this->migrator->add('agent.quiet_after_days', 7);
        $this->migrator->add('agent.viewing_booking', true);
        $this->migrator->add('agent.daily_summary', true);
        $this->migrator->add('agent.monthly_newsletter', true);
    }
};
