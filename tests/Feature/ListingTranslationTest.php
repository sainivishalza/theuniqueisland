<?php

use App\Filament\Resources\ListingTranslations\Pages\ManageListingTranslations;
use App\Models\Island;
use App\Models\ListingTranslation;
use App\Models\User;
use App\Settings\PanelSettings;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('drafts translations only when switched on, and shows one only after approval', function () {
    $this->seed(RolesSeeder::class);
    $island = Island::factory()->create(['status' => 'live', 'description' => ['en' => 'A quiet island of 12 hectares.']]);
    $brain = Mockery::mock(AgentBrain::class);
    $brain->shouldReceive('configured')->andReturn(true);
    $brain->shouldReceive('answer')->andReturn(new AgentAnswer('Una isla tranquila de 12 hectáreas.', 'general', false, '', 'test'));
    $this->app->instance(AgentBrain::class, $brain);

    $this->artisan('listings:translate');
    expect(ListingTranslation::count())->toBe(0);

    $panels = app(PanelSettings::class);
    $panels->ai_translate_listings = true;
    $panels->save();
    $this->artisan('listings:translate', ['--limit' => 1]);
    $this->artisan('listings:translate', ['--limit' => 1]);

    expect(ListingTranslation::count())->toBe(2)
        ->and($island->fresh()->getTranslation('description', 'es', false))->toBeEmpty();

    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $draft = ListingTranslation::where('locale', 'es')->sole();
    Livewire::actingAs($admin)->test(ManageListingTranslations::class)->assertCanSeeTableRecords([$draft])->callTableAction('approve', $draft);

    expect($island->fresh()->getTranslation('description', 'es'))->toBe('Una isla tranquila de 12 hectáreas.')->and($draft->fresh()->status)->toBe('approved');
});
