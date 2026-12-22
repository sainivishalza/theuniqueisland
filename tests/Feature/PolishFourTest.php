<?php

use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('offers sort chips and shows each active filter as a tag that removes itself', function () {
    Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 90000, 'sale_currency' => 'USD']);
    $html = $this->get('/buy?max_price=500000&tour=1&sort=newest')->assertOk()->assertSee('Price: low to high')->assertSee('Active filters')->assertSee('Clear all filters')->getContent();
    expect($html)->toContain('aria-current="true"')->and($html)->toContain('Remove filter: Up to');
});

it('explains an empty result and offers a way on', function () {
    $this->get('/buy?min_price=999999999')->assertOk()->assertSee('No islands match')->assertSee('Clear all filters')->assertSee('Find my island');
});

it('puts the safety facts in one row under the hero', function () {
    $this->get('/')->assertOk()->assertSee('No payments taken here')->assertSee('Ownership guide')->assertSee('How we verify');
});

it('shows a footer with four columns including one for hosts', function () {
    $this->get('/')->assertOk()->assertSee('For hosts')->assertSee('/host/become', false);
});

it('marks the best value in the comparison', function () {
    $a = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 100000, 'sale_currency' => 'USD', 'area_ha' => 5]);
    $b = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 300000, 'sale_currency' => 'USD', 'area_ha' => 9]);
    $html = $this->get('/compare?i[]='.$a->slug.'&i[]='.$b->slug)->assertOk()->getContent();
    expect(substr_count($html, '>Best<'))->toBeGreaterThanOrEqual(2);
});

it('gives the error page a way to the listings', function () {
    $this->get('/no-such-page-here')->assertNotFound()->assertSee('Browse islands');
});
