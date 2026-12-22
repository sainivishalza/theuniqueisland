<?php

use App\Actions\Mail\BrokerMail;
use App\Models\Host;
use App\Models\Island;
use App\Models\IslandPriceChange;
use App\Models\PriceProposal;
use App\Models\User;
use App\Support\MissingDetails;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array']);
});

it('lets staff place a missing pin, and nobody else', function () {
    $island = Island::factory()->create(['status' => 'live', 'lat' => null, 'lng' => null, 'title' => ['en' => 'Pinless Cay']]);
    $this->actingAs(User::factory()->create())->get('/staff/pins')->assertForbidden();
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->get('/staff/pins')->assertOk()->assertSee('Pinless Cay')->assertSee('noindex');
    $this->post('/staff/pins/'.$island->id, ['lat' => 10.5, 'lng' => 120.5])->assertRedirect();
    expect((float) $island->fresh()->lat)->toBe(10.5);
});

it('takes missing details from a broker as suggestions, not as changes', function () {
    $broker = Host::factory()->create();
    $island = Island::factory()->create(['host_id' => $broker->id, 'status' => 'live', 'lat' => null, 'lng' => null, 'sale_price' => null, 'rent_price_night' => null]);
    expect(MissingDetails::for($broker)->first()['missing'])->toContain('price', 'map position', 'photos');

    $link = app(BrokerMail::class)->link($broker, 'broker.details');
    $this->post($link, ['island' => $island->id, 'price' => 50000, 'currency' => 'USD', 'position' => '10.25, 120.75'])->assertRedirect();
    $island->refresh();
    expect($island->sale_price)->toBeNull()->and($island->lat)->toBeNull()->and((float) $island->proposed_lat)->toBe(10.25)->and((float) PriceProposal::sole()->new_price)->toBe(50000.0);
    $this->post($link, ['island' => Island::factory()->create()->id, 'price' => 1])->assertNotFound();
    $this->get(app(BrokerMail::class)->link($broker))->assertSee('Missing details');
});

it('sends the monthly report', function () {
    $this->artisan('report:monthly')->expectsOutput('Sent.')->assertSuccessful();
});

it('draws the price history of an island that changed price', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 80, 'sale_currency' => 'USD']);
    IslandPriceChange::create(['island_id' => $island->id, 'old_price' => 100, 'new_price' => 90, 'currency' => 'USD']);
    IslandPriceChange::create(['island_id' => $island->id, 'old_price' => 90, 'new_price' => 80, 'currency' => 'USD']);
    expect($island->fresh()->priceSparkline())->toBe('0,5 100,25 200,45');
    $this->get('/island/'.$island->slug)->assertOk()->assertSee('points="0,5 100,25 200,45"', false);
});
