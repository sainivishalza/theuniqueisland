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

    public static function group(): string
    {
        return 'panels';
    }
}
