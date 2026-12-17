<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.hero_video', null);
        $this->migrator->update('site.home_sections', function (array $sections) {
            $sections = array_values(array_diff($sections, ['near_you', 'guides']));
            array_splice($sections, array_search('featured', $sections, true) + 1, 0, ['near_you']);
            array_splice($sections, array_search('testimonials', $sections, true) + 1, 0, ['guides']);

            return $sections;
        });
    }
};
