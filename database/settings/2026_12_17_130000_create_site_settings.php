<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = [
            'site_name' => 'The Unique Island',
            'logo' => null,
            'favicon' => null,
            'color_navy' => '#0B1D2A',
            'color_teal' => '#1AA6B7',
            'color_sand' => '#F4EBDD',
            'color_gold' => '#C9A24B',
            'contact_email' => 'hello@theuniqueisland.com',
            'whatsapp' => null,
            'facebook' => null,
            'instagram' => null,
            'youtube' => null,
            'default_currency' => 'USD',
            'fx_rates' => ['USD' => 1, 'EUR' => 0.92, 'GBP' => 0.79, 'PHP' => 56.0, 'INR' => 83.0, 'AED' => 3.67, 'AUD' => 1.52],
            'analytics_id' => null,
            'home_sections' => ['hero', 'featured', 'destinations', 'how_it_works', 'host_cta', 'testimonials', 'newsletter'],
            'footer_text' => 'Never pay a deposit before verifying title.',
            'cookie_text' => 'We use cookies to improve your experience. You can accept or decline non-essential cookies.',
        ];

        foreach ($defaults as $key => $value) {
            $this->migrator->add("site.{$key}", $value);
        }
    }
};
