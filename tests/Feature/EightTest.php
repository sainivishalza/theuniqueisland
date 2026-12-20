<?php

use App\Filament\Resources\Hosts\HostResource;
use App\Filament\Resources\Islands\IslandResource;
use App\Models\Country;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use App\Support\Catalogue;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->island = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'area_ha' => 10, 'listing_type' => 'sale', 'sale_price' => 100000, 'sale_currency' => 'USD', 'title' => ['en' => 'Search Cay']]);
});

it('starts in the currency of the browser country and keeps the visitor choice', function () {
    $this->get('/buy', ['Accept-Language' => 'en-GB'])->assertSee('GBP ');
    $this->withSession(['currency' => 'PHP'])->get('/buy', ['Accept-Language' => 'en-GB'])->assertSee('PHP ');
});

it('shows sizes in the unit the visitor picked', function () {
    $this->get('/buy')->assertSee('10 ha');
    $this->get('/units/acres');
    $this->get('/buy')->assertSee('24.7 acres');
    $this->get('/units/miles')->assertNotFound();
});

it('makes a country catalogue as a PDF', function () {
    expect(Catalogue::pdf(Country::where('code', 'PH')->firstOrFail()))->toStartWith('%PDF');
});

it('finds islands and brokers from the admin search box, for staff only', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    Host::factory()->create(['display_name' => 'Search Brokers']);
    $this->actingAs($admin);
    expect(IslandResource::getGlobalSearchResults('Search Cay'))->toHaveCount(1)
        ->and(HostResource::getGlobalSearchResults('Search Brokers'))->toHaveCount(1);
    $this->actingAs(User::factory()->create());
    expect(IslandResource::canGloballySearch())->toBeFalse();
});
