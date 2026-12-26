<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SiteSettings extends Settings
{
    public string $site_name;

    public ?string $logo;

    public ?string $favicon;

    public ?string $hero_video;

    public string $color_navy;

    public string $color_teal;

    public string $color_sand;

    public string $color_gold;

    public ?string $contact_email;

    public ?string $whatsapp;

    public ?string $facebook;

    public ?string $instagram;

    public ?string $youtube;

    public string $default_currency;

    /** @var array<string, float> currency code => units per 1 USD */
    public array $fx_rates;

    /** ISO date-time of the last automatic rate update, or null when the rates were only typed in by hand. */
    public ?string $fx_updated_at = null;

    public ?string $analytics_id;

    public ?string $google_verification = null;

    public ?string $bing_verification = null;

    /** Site domain registered with Plausible (cookie-free analytics, no consent banner needed), e.g. theuniqueisland.com. */
    public ?string $plausible_domain = null;

    /** @var array<int, string> */
    public array $home_sections;

    public ?string $footer_text;

    /** Largest width kept for listing photos: 1920 (HD) or 3840 (4K). Bigger uploads are scaled down, never up. */
    public int $photo_max_width;

    public int $photo_quality;

    public bool $watermark_enabled;

    public ?string $watermark_text;

    /** Home page words. Empty means the built-in, translated text. */
    public ?string $hero_title;

    public ?string $hero_subtitle;

    public ?string $hero_image;

    public ?string $host_cta_title;

    public ?string $host_cta_text;

    public ?string $cookie_text;

    // Ready emails offered in Admin, Mail: name, subject, body, with_islands.
    public array $mail_templates;

    // The commission agreement brokers accept online. {company}, {sale} and {rent} are filled in.
    public string $agreement_terms;

    // Call and viewing times offered on the contact page, Monday to Saturday, in this time zone.
    public array $booking_times;

    // The listing shown as the island of the week on the home page and in the drafted newsletter; null for none.
    public ?int $island_of_week;

    // Short ready answers offered while writing an email: name, text.
    public array $reply_snippets;

    public string $booking_timezone;

    public static function group(): string
    {
        return 'site';
    }
}
