<?php

use App\Filament\Pages\ManageAgent;
use App\Models\Host;
use App\Models\User;
use App\Settings\AgentSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

it('lets an admin switch the agent and its parts on and off without touching server files', function () {
    expect(app(AgentSettings::class)->enabled)->toBeFalse()->and(app(AgentSettings::class)->outreach_per_day)->toBe(20);

    Livewire::actingAs($this->admin)->test(ManageAgent::class)->assertOk()->assertSee('No AI provider is set up yet')
        ->fillForm(['enabled' => true, 'alert_email' => 'owner@example.test', 'batch' => 3, 'chat_enabled' => true, 'chat_max_messages' => 10, 'chat_daily_limit' => 20, 'outreach_enabled' => false, 'outreach_per_day' => 15])
        ->call('save')->assertHasNoFormErrors();

    app()->forgetInstance(AgentSettings::class);
    AgentSettings::applyToConfig();
    expect(config('agent.enabled'))->toBeTrue()->and(config('agent.alert_email'))->toBe('owner@example.test')->and(config('agent.batch'))->toBe(3)
        ->and(config('agent.chat_enabled'))->toBeTrue()->and(config('agent.outreach_enabled'))->toBeFalse()->and(config('agent.outreach_per_day'))->toBe(15);

    // With outreach switched off, no invitations are drafted even though the agent is on.
    Host::factory()->create(['is_broker' => true]);
    $this->artisan('agent:outreach')->expectsOutputToContain('off')->assertSuccessful();
});

it('keeps the agent settings for admins only', function () {
    $host = User::factory()->create();
    $host->assignRole('host');
    $this->actingAs($host)->get(ManageAgent::getUrl())->assertForbidden();
    $this->actingAs($this->admin)->get(ManageAgent::getUrl())->assertOk()->assertSee('AI agent settings');
});
