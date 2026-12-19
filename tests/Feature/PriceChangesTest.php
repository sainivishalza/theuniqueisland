<?php

use App\Models\Island;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('lists real price changes, leaving demo listings out', function () {
    $this->get(route('price-changes'))->assertOk()->assertSee('No price changes yet.');

    $real = Island::factory()->create(['status' => 'live', 'is_demo' => false, 'title' => ['en' => 'Real Cay'], 'sale_price' => 500000, 'sale_currency' => 'USD']);
    $demo = Island::factory()->create(['status' => 'live', 'is_demo' => true, 'title' => ['en' => 'Pretend Cay'], 'sale_price' => 500000, 'sale_currency' => 'USD']);
    $real->update(['sale_price' => 450000]);
    $demo->update(['sale_price' => 450000]);
    app(PageCache::class)::flush();

    $this->get('/price-changes?v=2')->assertSee('Real Cay')->assertSee('USD 450,000')->assertSee('Reduced')->assertDontSee('Pretend Cay');
});

it('shows newly published islands on the home page and a starting price per country', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Fresh Cay'], 'published_at' => now(), 'sale_price' => 300000, 'sale_currency' => 'USD']);
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'published_at' => now()->subYear(), 'sale_price' => 900000, 'sale_currency' => 'USD']);

    $this->get('/')->assertSee('Just listed')->assertSee('Fresh Cay');
    $this->get(route('countries.index'))->assertSee('From USD 300,000');
});
