<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['offsite_backup' => false, 'backup_endpoint' => null, 'backup_region' => 'auto', 'backup_bucket' => null, 'telegram_alerts' => false, 'telegram_chat' => null,
            'pinterest_posts' => false, 'pinterest_board' => null, 'linkedin_posts' => false, 'linkedin_author' => null, 'whatsapp_broadcast' => false, 'whatsapp_template' => null, 'clarity_id' => null] as $key => $value) {
            $this->migrator->add('integrations.'.$key, $value);
        }
        foreach (['backup_key', 'backup_secret', 'telegram_token', 'pinterest_token', 'linkedin_token'] as $key) {
            $this->migrator->addEncrypted('integrations.'.$key, null);
        }

        // Switches for the batch of 50 in System, Panels. Anything that writes to people outside starts off.
        foreach ([
            'how_to_list_video' => null, 'headline_test' => false, 'headline_a' => null, 'headline_b' => null,
            'error_alerts' => true, 'slow_monitor' => true, 'slow_ms' => 2000, 'security_check' => true, 'dkim_selector' => 'default',
            'abandoned_reminder' => false, 'lost_survey' => false, 'price_suggestion' => false, 'deal_stage_emails' => false,
            'outreach_open_tracking' => false, 'viewers_now' => true, 'voice_notes' => true, 'broker_invites' => true, 'ai_blog_drafts' => true,
            'chat_away' => false, 'office_start' => '09:00', 'office_end' => '18:00', 'office_timezone' => 'Asia/Kolkata', 'away_text' => null,
        ] as $key => $value) {
            $this->migrator->add('panels.'.$key, $value);
        }
    }
};
