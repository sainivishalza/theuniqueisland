<?php

use App\Models\Island;
use App\Settings\SiteSettings;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(CountrySeeder::class);
    app(SiteSettings::class)->fill(['fx_rates' => ['USD' => 1, 'EUR' => 0.5, 'PHP' => 50, 'GBP' => 0.8, 'INR' => 80, 'AED' => 4, 'AUD' => 2], 'default_currency' => 'USD'])->save();
    $make = fn (string $title, int $price, string $currency) => Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale', 'title' => ['en' => $title], 'sale_price' => $price, 'sale_currency' => $currency]);
    $make('Euro Isle', 80000, 'EUR');   // USD 160,000
    $make('Peso Isle', 2000000, 'PHP'); // USD 40,000
});

it('compares prices in the currency the visitor chose', function () {
    $this->get('/buy?max_price=100000')->assertSee('Peso Isle')->assertDontSee('Euro Isle');
    $this->withSession(['currency' => 'EUR'])->get('/buy?max_price=100000')->assertSee('Peso Isle')->assertSee('Euro Isle');
    $this->withSession(['currency' => 'USD'])->get('/buy?sort=price_asc')->assertSeeInOrder(['Peso Isle', 'Euro Isle']);
});

it('keeps a budget page at the same budget in every currency', function () {
    foreach (['USD', 'EUR', 'PHP'] as $currency) {
        $this->withSession(['currency' => $currency])->get('/countries/ph/under/100000')->assertOk()->assertSee('Peso Isle')->assertDontSee('Euro Isle');
    }
    $this->withSession(['currency' => 'EUR'])->get('/countries/ph')->assertSee('EUR 20,000 to 80,000', false);
});
