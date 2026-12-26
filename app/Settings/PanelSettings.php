<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Which extra parts the buyer account, the host dashboard and the partner area show. Set in Admin, System, Panels. */
class PanelSettings extends Settings
{
    public bool $buyer_wanted_posts;

    public bool $host_wanted_matches;

    public bool $partner_profile_edit;

    public bool $partner_sites;

    /** Every host plan costs nothing, with no island limit and no end date. The site earns only commission on closed deals. */
    public bool $free_plans;

    /** How often brokers and owners get their views and enquiries by email: 7 (weekly) or 30 (monthly). */
    public int $broker_report_days;

    public bool $exit_popup;

    public bool $buyer_guide_pdf;

    public bool $live_qa;

    public ?string $live_qa_on;

    public ?string $live_qa_note;

    public bool $top_partner_badge;

    public bool $verified_buyers_see_private;

    public bool $broker_reviews;

    public ?string $how_to_list_video;

    public bool $headline_test;

    public ?string $headline_a;

    public ?string $headline_b;

    public bool $error_alerts;

    public bool $slow_monitor;

    public int $slow_ms;

    public bool $security_check;

    public ?string $dkim_selector;

    public bool $abandoned_reminder;

    public bool $lost_survey;

    public bool $price_suggestion;

    public bool $deal_stage_emails;

    public bool $viewers_now;

    public bool $voice_notes;

    public bool $enquiry_similar;

    public bool $intro_slip_auto;

    public bool $outcome_ask_broker;

    public bool $outcome_ask_buyer;

    public bool $broker_invites;

    public bool $ai_blog_drafts;

    public bool $chat_away;

    public string $office_start;

    public string $office_end;

    public string $office_timezone;

    public ?string $away_text;

    public bool $auto_first_reply = false;

    public bool $enquiry_telegram = false;

    public bool $daily_social_post = false;

    public bool $email_islands = false;

    public bool $follow_up_series = false;

    public bool $weekly_newsletter_draft = false;

    public bool $referral_page = false;

    public bool $ai_translate_listings = false;

    public static function group(): string
    {
        return 'panels';
    }
}
