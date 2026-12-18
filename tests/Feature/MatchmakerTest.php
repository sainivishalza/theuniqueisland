<?php

use App\Models\Island;
use App\Support\IslandMatch;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('ranks by the share of wishes a listing meets and says which ones it misses', function () {
    $fit = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 100000, 'sale_currency' => 'USD', 'area_ha' => 10, 'ownership_type' => 'freehold', 'amenities' => ['dock']]);
    Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 900000, 'sale_currency' => 'USD', 'area_ha' => 1, 'ownership_type' => 'leasehold', 'amenities' => []]);
    Island::factory()->create(['status' => 'draft', 'listing_type' => 'sale']);

    $ranked = app(IslandMatch::class)->rank(['listing' => 'sale', 'budget' => 200000, 'min_area' => 5, 'freehold' => 1, 'amenities' => ['dock']]);

    expect($ranked)->toHaveCount(2)->and($ranked[0]['island']->id)->toBe($fit->id)->and($ranked[0]['score'])->toBe(100)
        ->and($ranked[1]['score'])->toBe(0)->and($ranked[1]['missed'])->toContain('Dock');
});

it('shows the form, then results, and rejects nonsense', function () {
    Island::factory()->create(['status' => 'live', 'listing_type' => 'both']);

    $this->get(route('matchmaker'))->assertOk()->assertSee('Show my matches')->assertDontSee('Closest matches');
    $this->get(route('matchmaker', ['listing' => 'rent', 'min_area' => 1]))->assertOk()->assertSee('Closest matches')->assertSee('of your wishes');
    $this->get(route('matchmaker', ['island_type' => 'moon']))->assertSessionHasErrors('island_type');
});

it('lets visitors reject or choose cookies and reopen the choice', function () {
    $this->get('/')->assertSee('Reject non-essential')->assertSee('Cookie settings')->assertSee('Essential (always on)');
});
