<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.photo_max_width', 1920);
        $this->migrator->add('site.photo_quality', 80);
        $this->migrator->add('site.watermark_enabled', false);
        $this->migrator->add('site.watermark_text', null);
    }
};
