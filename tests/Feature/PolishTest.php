<?php

use App\Models\Island;
use App\Models\Page;
use App\Models\Plan;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(CountrySeeder::class));

it('shows country cards with the price and a plain card for guides', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 90000, 'sale_currency' => 'USD']);
    Page::create(['slug' => 'g1', 'kind' => 'guide', 'is_published' => true, 'title' => ['en' => 'A Guide'], 'meta_description' => 'About it', 'blocks' => []]);
    $this->get('/countries')->assertOk()->assertSee('dest-name', false)->assertSee('Philippines')->assertSee('From USD 90,000');
    $this->get('/guides')->assertOk()->assertSee('A Guide')->assertSee('Read the guide');
});

it('does not repeat the plan name as its own price', function () {
    Plan::create(['name' => 'Free', 'slug' => 'free-test', 'price' => 0, 'currency' => 'USD', 'max_islands' => 3, 'is_active' => true, 'sort' => 1]);
    $page = $this->get('/plans')->assertOk()->getContent();
    expect($page)->toContain('<p class="eyebrow">Plan</p>')->not->toContain('<p class="eyebrow">Free</p>');
});

it('invites the visitor to find islands near them without a blank block', function () {
    $this->get('/')->assertOk()->assertSee('See the listings closest to where you are.');
});
