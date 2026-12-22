<?php

use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(CountrySeeder::class));

it('shows where the island is on a card, and says when there is no price', function () {
    Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => null, 'rent_price_night' => null, 'region' => 'Karuah, New South Wales', 'tagline' => ['en' => '55.9 ha private island in a very long sentence']]);
    $this->get('/buy')->assertOk()->assertSee('Karuah, New South Wales')->assertSee('Price on request')->assertDontSee('very long sentence');
});

it('puts a lone featured island in the same row as the newest ones', function () {
    $featured = Island::factory()->create(['status' => 'live', 'is_featured' => true, 'published_at' => now()->subYear(), 'title' => ['en' => 'Lone Star Cay']]);
    $new = Island::factory()->create(['status' => 'live', 'published_at' => now(), 'title' => ['en' => 'Fresh Cay']]);
    $this->get('/')->assertOk()->assertSee('Featured and just listed')->assertSee('Lone Star Cay')->assertSee('Fresh Cay')->assertDontSee('Featured islands');
});
