<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Everything about the AI agent that the owner switches on, off or tunes in Admin, System, AI agent settings.
 * The values are put into config('agent.*') when the app starts (see applyToConfig), so the rest of the code reads one place.
 */
class AgentSettings extends Settings
{
    public bool $enabled;

    public ?string $alert_email;

    public int $batch;

    public bool $handoff_on_judgement;

    public bool $qa_needs_approval;

    public bool $chat_enabled;

    public int $chat_max_messages;

    public int $chat_daily_limit;

    public bool $outreach_enabled;

    public int $outreach_per_day;

    public static function group(): string
    {
        return 'agent';
    }

    /** Copies the saved settings over config('agent.*'). Before the settings table exists (first install, tests), the server's settings stay in force. */
    public static function applyToConfig(): void
    {
        try {
            $s = app(self::class);
            config([
                'agent.enabled' => $s->enabled, 'agent.alert_email' => $s->alert_email ?: config('agent.alert_email'), 'agent.batch' => $s->batch, 'agent.handoff_on_judgement' => $s->handoff_on_judgement, 'agent.qa_needs_approval' => $s->qa_needs_approval,
                'agent.chat_enabled' => $s->chat_enabled, 'agent.chat_max_messages' => $s->chat_max_messages, 'agent.chat_daily_limit' => $s->chat_daily_limit,
                'agent.outreach_enabled' => $s->outreach_enabled, 'agent.outreach_per_day' => $s->outreach_per_day,
            ]);
        } catch (\Throwable) {
            // No settings saved yet: keep the values from config/agent.php.
        }
    }
}
