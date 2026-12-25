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

    public static function group(): string
    {
        return 'panels';
    }
}
