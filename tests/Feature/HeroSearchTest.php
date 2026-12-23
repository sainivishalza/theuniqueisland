<?php

use App\Models\Country;
use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('lists only countries that have a live island, and a new one as soon as it is published', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale']);
    Island::factory()->create(['status' => 'draft', 'country_code' => 'GR']);

    expect(Country::withIslands()->pluck('code')->all())->toBe(['PH']);
    $this->get('/')->assertOk()->assertSee('<option value="PH">Philippines (1)</option>', false)->assertDontSee('<option value="GR">', false)->assertSee('heroSearch(', false);

    Island::factory()->create(['status' => 'live', 'country_code' => 'GR', 'listing_type' => 'sale']);
    expect(Country::withIslands()->pluck('code')->all())->toBe(['GR', 'PH']);
    $this->get('/buy')->assertOk()->assertSee('value="GR"', false);
});

it('offers for rent only the countries with an island to rent', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale']);
    Island::factory()->create(['status' => 'live', 'country_code' => 'FJ', 'listing_type' => 'both']);

    expect(Country::withIslands('rent')->pluck('code')->all())->toBe(['FJ'])
        ->and(Country::withIslands('sale')->pluck('code')->all())->toBe(['FJ', 'PH']);
});

it('counts what the search would show', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 80000, 'sale_currency' => 'USD', 'area_ha' => 3]);
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 900000, 'sale_currency' => 'USD', 'area_ha' => 30]);
    Island::factory()->create(['status' => 'draft', 'country_code' => 'PH', 'listing_type' => 'sale']);

    $this->getJson('/search/count?listing=sale&country=PH')->assertOk()->assertExactJson(['count' => 2]);
    $this->getJson('/search/count?listing=sale&country=PH&max_price=100000')->assertExactJson(['count' => 1]);
    $this->getJson('/search/count?listing=sale&min_ha=10')->assertExactJson(['count' => 1]);
    $this->getJson('/search/count?country=TOOLONG')->assertStatus(422);
});

it('shows the Rent switch only when there is a real island to rent', function () {
    Island::factory()->create(['status' => 'live', 'listing_type' => 'rent', 'is_demo' => true]);
    $this->get('/')->assertOk()->assertDontSee("setMode('rent')", false)->assertDontSee('Rent for a week');

    Island::factory()->create(['status' => 'live', 'listing_type' => 'rent', 'is_demo' => false]);
    $this->get('/')->assertOk()->assertSee("setMode('rent')", false)->assertSee('Rent for a week');
});
