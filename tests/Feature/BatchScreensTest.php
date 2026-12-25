<?php

use App\Filament\Widgets\CommissionForecastWidget;
use App\Filament\Widgets\ListingGoalWidget;
use App\Models\Deal;
use App\Models\Island;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('opens every admin screen this batch touched', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $island = Island::factory()->create(['status' => 'live']);
    Deal::create(['island_id' => $island->id, 'host_id' => $island->host_id, 'buyer_name' => 'Ann', 'stage' => 'viewing', 'currency' => 'USD']);

    foreach (['/admin', '/admin/search-terms', '/admin/ai-providers', '/admin/deals', '/admin/agent-drafts', '/admin/manage-agent', '/admin/manage-panels', '/admin/manage-outreach', '/admin/manage-integrations', '/admin/outreach-leads', '/admin/hosts', '/admin/hosts/'.$island->host_id.'/edit', '/admin/pages', '/admin/callback-requests'] as $path) {
        $this->actingAs($admin)->get($path)->assertOk();
    }
});

it('opens the new public pages', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale']);

    foreach (['/island/'.$island->slug, '/new-and-sold', '/buying-rules/compare', '/due-diligence', '/buy'] as $path) {
        $this->get($path)->assertOk();
    }
});

it('draws the dashboard figures', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH']);

    Livewire::actingAs($admin)->test(CommissionForecastWidget::class)->assertOk()->assertSee('Waiting to be paid');
    Livewire::actingAs($admin)->test(ListingGoalWidget::class)->assertOk()->assertSee('Countries with listings');
});
