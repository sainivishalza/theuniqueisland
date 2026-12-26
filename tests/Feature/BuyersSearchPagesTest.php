<?php

use App\Models\Island;
use App\Models\Page;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(CountrySeeder::class);
    $this->island = Island::factory()->create(['status' => 'live', 'country_code' => 'CA', 'island_type' => 'lake', 'listing_type' => 'sale', 'sale_price' => 500000, 'sale_currency' => 'USD']);
});

it('answers the common questions on a country page from the live listings', function () {
    $this->get('/countries/CA')->assertOk()->assertSee('data-country-questions', false)->assertSee('"@type":"FAQPage"', false)
        ->assertSee(route('islands.country-type', ['ca', 'lake']), false);
});

it('has a page per kind of island in a country, only where there are some', function () {
    $this->get('/countries/CA/type/lake')->assertOk()->assertSee('Lake islands in Canada');
    $this->get('/countries/CA/type/atoll')->assertNotFound();
});

it('shows what listed islands ask, leaving demo listings out', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'CA', 'sale_price' => 9_000_000, 'sale_currency' => 'USD', 'is_demo' => true]);

    $this->get('/island-prices')->assertOk()->assertSee('Middle asking price of 1 islands')->assertSee('Canada (1)');
});

it('leaves the offer out of the listing data when there is no price', function () {
    $this->get(route('islands.show', $this->island->slug))->assertOk()->assertSee('"@type":"Offer"', false)->assertSee('PostalAddress', false);

    $this->island->update(['sale_price' => null, 'rent_price_night' => null]);
    $this->get(route('islands.show', $this->island->slug).'?again=1')->assertOk()->assertDontSee('"@type":"Offer"', false);
});

it('links a guide to the listings of the country it is about', function () {
    Page::create(['slug' => 'buying-an-island-in-canada', 'kind' => 'guide', 'is_published' => true, 'title' => 'Buying an island in Canada', 'blocks' => []]);

    $this->get('/guides/buying-an-island-in-canada')->assertOk()->assertSee(route('countries.show', 'ca'), false);
});
