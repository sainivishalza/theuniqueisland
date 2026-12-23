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
    $this->get('/')->assertOk()->assertSee('<option value="PH">Philippines (1)</option>', false)->assertDontSee('<option value="GR">', false);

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
