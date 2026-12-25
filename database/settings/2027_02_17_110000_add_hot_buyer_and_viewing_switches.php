<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // An email to the owner the moment a serious buyer writes, asks for a call, books a viewing or makes an offer.
        $this->migrator->add('agent.hot_buyer_alerts', true);
        $this->migrator->add('agent.hot_buyer_min_score', 3);
        // A "book a video call or a visit" form on every island page.
        $this->migrator->add('agent.viewing_on_island_page', true);
    }
};
