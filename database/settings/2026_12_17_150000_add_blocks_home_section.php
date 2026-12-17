<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // "blocks" renders the Page with slug "home" (block builder) so admins can add content without code.
        $this->migrator->update('site.home_sections', function (array $sections) {
            if (! in_array('blocks', $sections, true)) {
                array_splice($sections, array_search('how_it_works', $sections, true), 0, ['blocks']);
            }

            return $sections;
        });
    }
};
