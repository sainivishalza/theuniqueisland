<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['hero_title', 'hero_subtitle', 'hero_image', 'host_cta_title', 'host_cta_text'] as $name) {
            $this->migrator->add('site.'.$name, null);
        }
    }
};
