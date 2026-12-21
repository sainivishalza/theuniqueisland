<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.island_of_week', null);
        $this->migrator->update('site.home_sections', function ($sections): array {
            $sections = (array) $sections;
            if (! in_array('island_of_week', $sections, true)) {
                array_splice($sections, min(1, count($sections)), 0, ['island_of_week']);
            }

            return $sections;
        });
    }
};
