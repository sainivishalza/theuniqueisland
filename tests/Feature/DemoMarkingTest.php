<?php

use App\Models\Country;
use App\Models\Island;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('marks a demo listing and keeps its price out of the country figures', function () {
    $country = Country::firstOrCreate(['code' => 'BS'], ['name' => 'Bahamas']);
    Island::factory()->create(['country_code' => $country->code, 'status' => 'live', 'listing_type' => 'sale', 'sale_price' => 900000, 'sale_currency' => 'USD', 'area_ha' => 1, 'is_demo' => true]);

    $this->get('/countries/bs')->assertOk()
        ->assertSee('Demo listing')
        ->assertViewHas('stats', fn (array $stats) => $stats['median_per_ha'] === null && $stats['min_price'] === null);
});
