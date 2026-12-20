<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.booking_times', ['10:00', '11:00', '12:00', '15:00', '16:00', '17:00']);
        $this->migrator->add('site.booking_timezone', 'Asia/Kolkata');
    }
};
