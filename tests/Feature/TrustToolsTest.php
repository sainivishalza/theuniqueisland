<?php

use App\Models\Island;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use App\Settings\VerificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('says on the passport exactly what was and was not checked', function () {
    // These checks are about our team's own two checks; the lawyer's confirmation is covered in OwnershipVerificationTest.
    app(VerificationSettings::class)->fill(['needs_lawyer' => false])->save();
    $island = Island::factory()->create(['status' => 'live', 'verification' => ['documents_seen'], 'ownership_type' => 'tax_declaration']);

    $this->get(route('islands.passport', $island->slug))->assertOk()
        ->assertSee('Partly checked')->assertSee('Tax declaration only')->assertSee('Done')->assertSee('Not done')
        ->assertSee('do not search government land registries');

    $island->update(['verification' => ['documents_seen', 'host_called']]);
    app(PageCache::class)::flush();
    $this->get(route('islands.passport', $island->slug))->assertSee('Verified listing');
});

it('warns on a demo passport and hides passports of listings that are not live', function () {
    $demo = Island::factory()->create(['status' => 'live', 'is_demo' => true]);
    $draft = Island::factory()->create(['status' => 'draft']);

    $this->get(route('islands.passport', $demo->slug))->assertOk()->assertSee('This is a demo listing');
    $this->get(route('islands.passport', $draft->slug))->assertNotFound();
});

it('offers a checklist, named for an island when one is given', function () {
    $island = Island::factory()->create(['status' => 'live']);

    $this->get(route('due-diligence'))->assertOk()->assertSee('not legal advice')->assertSee('Never pay a deposit');
    $this->get(route('due-diligence', ['island' => $island->slug]))->assertOk()->assertSee($island->getTranslation('title', 'en'));
    $this->get(route('due-diligence', ['island' => ['x']]))->assertOk();
    $this->get(route('islands.show', $island->slug))->assertSee('Ownership passport')->assertSee('Buyer checklist');
});

it('compares the facts that matter and links to the trust pages', function () {
    $island = Island::factory()->create(['status' => 'live', 'sale_price' => 100000, 'area_ha' => 10, 'sale_currency' => 'USD', 'nearest_airport' => 'Busuanga', 'airport_distance_km' => 30, 'verification' => []]);

    $this->get('/compare?i[]='.$island->slug)->assertOk()->assertSee('Price per hectare')->assertSee('USD 10,000')->assertSee('Busuanga, 30 km')->assertSee('Not yet verified')->assertSee(route('islands.passport', $island->slug), false);
});
