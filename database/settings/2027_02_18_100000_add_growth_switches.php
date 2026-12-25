<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Growth features, each switched in Admin, System, Panels.
        $this->migrator->add('panels.broker_report_days', 7);
        $this->migrator->add('panels.exit_popup', true);
        $this->migrator->add('panels.buyer_guide_pdf', true);
        $this->migrator->add('panels.live_qa', false);
        $this->migrator->add('panels.live_qa_on', null);
        $this->migrator->add('panels.live_qa_note', null);
        $this->migrator->add('panels.top_partner_badge', true);
        $this->migrator->add('panels.verified_buyers_see_private', true);
        $this->migrator->add('panels.broker_reviews', true);
    }
};
