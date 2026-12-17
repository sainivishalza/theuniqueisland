<?php

use App\Models\Country;
use App\Models\Island;
use App\Models\User;
use App\Support\Recommendations;
use App\Support\Valuation;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
});

function sale(array $attrs = []): Island
{
    return Island::factory()->create($attrs + ['status' => 'live', 'listing_type' => 'sale', 'country_code' => 'PH', 'sale_currency' => 'USD', 'sale_price' => 1_000_000, 'area_ha' => 10, 'island_type' => 'ocean']);
}

// ---------- valuation ----------

it('gives a price range from similar listings and says where the asking price sits', function () {
    foreach ([80_000, 90_000, 100_000, 110_000, 120_000, 130_000] as $perHa) {
        sale(['sale_price' => $perHa * 10]); // 800k to 1.3M for 10 ha
    }
    $valuation = new Valuation;

    $within = sale(['sale_price' => 1_000_000]);
    $estimate = $valuation->estimate($within);
    expect($estimate['count'])->toBe(6)->and($estimate['low'])->toBeLessThan($estimate['mid'])->and($estimate['mid'])->toBeLessThan($estimate['high'])->and($estimate['position'])->toBe('within');

    expect($valuation->estimate(sale(['sale_price' => 100_000]))['position'])->toBe('below');
    expect($valuation->estimate(sale(['sale_price' => 9_000_000]))['position'])->toBe('above');
});

it('says nothing when there are too few comparables, in another currency or country, or without a size', function () {
    $lone = sale();
    sale();
    sale();
    expect((new Valuation)->estimate($lone))->toBeNull(); // only 2 others

    Cache::flush();
    foreach (range(1, 6) as $i) {
        sale(['sale_currency' => 'EUR']);
        sale(['country_code' => 'FJ']);
    }
    expect((new Valuation)->estimate($lone))->toBeNull(); // the others are in another currency or country

    expect((new Valuation)->estimate(sale(['area_ha' => 0])))->toBeNull();
    expect((new Valuation)->estimate(sale(['country_code' => null])))->toBeNull();
});

it('prefers islands of the same type, and shows the range on the island page with a clear warning', function () {
    foreach (range(1, 5) as $i) {
        sale(['island_type' => 'lake', 'sale_price' => 300_000]);        // cheap lakes
        sale(['island_type' => 'ocean', 'sale_price' => 2_000_000]);     // dear ocean islands
    }
    $ocean = sale(['island_type' => 'ocean', 'sale_price' => 2_100_000]);

    $e = (new Valuation)->estimate($ocean);
    expect($e['scope'])->toContain('ocean')->and($e['mid'])->toBeGreaterThan(1_500_000);

    $this->get('/island/'.$ocean->slug)->assertSee('Similar listings suggest about')->assertSee('not an appraisal')->assertSee('independent valuation');
    $rentOnly = sale(['listing_type' => 'rent', 'sale_price' => null, 'rent_price_night' => 500]);
    $this->get('/island/'.$rentOnly->slug)->assertDontSee('Similar listings suggest');
});

// ---------- airport and area search ----------

it('filters by distance to an airport and ignores islands with no airport given', function () {
    sale(['title' => ['en' => 'Near Cay'], 'airport_distance_km' => 20]);
    sale(['title' => ['en' => 'Far Cay'], 'airport_distance_km' => 300]);
    sale(['title' => ['en' => 'Unknown Cay'], 'airport_distance_km' => null]);

    $this->get('/islands?max_airport_km=50')->assertSee('Near Cay')->assertDontSee('Far Cay')->assertDontSee('Unknown Cay');
    $this->getJson('/api/v1/islands?max_airport_km=50')->assertOk()->assertJsonCount(1, 'data');
});

it('searches inside a drawn area and ignores a nonsense one', function () {
    sale(['title' => ['en' => 'Inside Cay'], 'lat' => 10.5, 'lng' => 119.5]);
    sale(['title' => ['en' => 'Outside Cay'], 'lat' => -20.0, 'lng' => 178.0]);

    $this->get('/islands?bbox=9,118,12,121')->assertSee('Inside Cay')->assertDontSee('Outside Cay');
    $this->get('/islands?bbox=12,121,9,118')->assertSee('Inside Cay')->assertSee('Outside Cay'); // south above north: ignored
    $this->get('/islands?bbox=nonsense')->assertSessionHasErrors('bbox');
    $this->get('/islands?bbox=1,2,3')->assertSessionHasErrors('bbox');
    $this->get('/islands?bbox=9,118,12,121')->assertSee('Clear area', false)->assertSee('Search this area');
});

// ---------- country pages ----------

it('has a page per country built from live listings only', function () {
    sale(['country_code' => 'PH', 'sale_price' => 500_000, 'area_ha' => 5, 'title' => ['en' => 'Philippine Cay']]);
    sale(['country_code' => 'PH', 'sale_price' => 1_500_000, 'area_ha' => 10]);
    sale(['country_code' => 'PH', 'status' => 'draft', 'title' => ['en' => 'Hidden Draft']]);
    sale(['country_code' => 'FJ']);

    $this->get('/countries')->assertOk()->assertSee('Philippines')->assertSee('Fiji')->assertDontSee('Greece');
    $page = $this->get('/countries/ph')->assertOk()->assertSee('Private islands in Philippines')->assertSee('Philippine Cay')->assertDontSee('Hidden Draft')->assertSee('USD 500,000 to 1,500,000')->assertSee('median asking price')->assertSee('"@type":"BreadcrumbList"', false);
    expect($page->getContent())->toContain('Live listings');
    $this->get('/countries/PH')->assertOk();

    $empty = Country::where('code', 'GR')->firstOrFail();
    $this->get('/countries/'.strtolower($empty->code))->assertNotFound();
    $this->get('/countries/zz')->assertNotFound();
    $this->get('/countries/philippines')->assertNotFound();
});

// ---------- recommendations ----------

it('suggests islands like the ones a person saved, never ones they already saved, and tracks nothing else', function () {
    $user = User::factory()->create();
    expect((new Recommendations)->for($user))->toHaveCount(0);

    $saved = sale(['country_code' => 'PH', 'island_type' => 'ocean', 'sale_price' => 1_000_000]);
    $user->favourites()->attach($saved->id);
    $good = sale(['country_code' => 'PH', 'island_type' => 'ocean', 'sale_price' => 900_000, 'title' => ['en' => 'Good Match']]);
    $ok = sale(['country_code' => 'PH', 'island_type' => 'lake', 'sale_price' => 9_000_000, 'title' => ['en' => 'Okay Match']]);
    $bad = sale(['country_code' => 'FJ', 'island_type' => 'lake', 'sale_price' => 9_000_000, 'listing_type' => 'rent', 'title' => ['en' => 'Poor Match']]);
    sale(['country_code' => 'PH', 'status' => 'draft', 'title' => ['en' => 'Draft Match']]);

    $picks = (new Recommendations)->for($user);

    expect($picks->pluck('id')->all())->toBe([$good->id, $ok->id])->not->toContain($saved->id)->not->toContain($bad->id);
    $this->actingAs($user)->get('/account')->assertSee('Islands you might like')->assertSee('Good Match')->assertDontSee('Poor Match')->assertDontSee('Draft Match');

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->get('/account')->assertDontSee('Islands you might like');
});
