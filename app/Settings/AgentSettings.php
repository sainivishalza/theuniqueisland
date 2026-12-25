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

    public bool $spam_filter;

    public bool $learn_from_edits;

    public bool $match_buyers;

    public bool $quiet_followup;

    public bool $quiet_followup_auto;

    public int $quiet_after_days;

    public bool $viewing_booking;

    public bool $daily_summary;

    public bool $monthly_newsletter;

    public bool $hot_buyer_alerts;

    public bool $sold_alternatives;

    public bool $ai_down_alert;

    public bool $faq_ideas;

    public bool $photo_alt;

    public int $hot_buyer_min_score;

    public bool $viewing_on_island_page;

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
                'agent.spam_filter' => $s->spam_filter, 'agent.learn_from_edits' => $s->learn_from_edits, 'agent.match_buyers' => $s->match_buyers,
                'agent.quiet_followup' => $s->quiet_followup, 'agent.quiet_followup_auto' => $s->quiet_followup_auto, 'agent.quiet_after_days' => $s->quiet_after_days, 'agent.viewing_booking' => $s->viewing_booking,
                'agent.ai_down_alert' => $s->ai_down_alert, 'agent.faq_ideas' => $s->faq_ideas, 'agent.photo_alt' => $s->photo_alt, 'agent.daily_summary' => $s->daily_summary, 'agent.monthly_newsletter' => $s->monthly_newsletter,
                'agent.hot_buyer_alerts' => $s->hot_buyer_alerts, 'agent.sold_alternatives' => $s->sold_alternatives, 'agent.hot_buyer_min_score' => $s->hot_buyer_min_score, 'agent.viewing_on_island_page' => $s->viewing_on_island_page,
            ]);
        } catch (\Throwable) {
            // No settings saved yet: keep the values from config/agent.php.
        }
    }
}
