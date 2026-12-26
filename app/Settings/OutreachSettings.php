<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** The broker and lawyer finder, set in Admin, System, Broker and lawyer finder. The search key is stored encrypted and never shown again. */
class OutreachSettings extends Settings
{
    public bool $finder_enabled;

    public bool $auto_send;

    public string $search_provider;

    public ?string $search_api_key;

    /** @var array<int, string> */
    public array $broker_searches;

    /** @var array<int, string> searches with {country} in them */
    public array $lawyer_searches;

    public int $searches_per_run;

    public int $sites_per_run;

    public int $followup_days;

    public bool $quick_listing_enabled;

    public bool $quick_listing_signin;

    public bool $local_language;

    public bool $find_lawyers;

    public static function group(): string
    {
        return 'outreach';
    }

    public static function encrypted(): array
    {
        return ['search_api_key'];
    }
}
