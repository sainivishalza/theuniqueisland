<?php

use App\Models\Island;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\NewIslandMatches;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function liveIsland(array $attrs = []): Island
{
    return Island::factory()->create($attrs + ['listing_type' => 'sale', 'status' => 'live', 'sale_price' => 500000, 'sale_currency' => 'USD', 'area_ha' => 10, 'country_code' => 'PH']);
}

// ---------- price history ----------

it('records price changes, and a cut shows as "Price reduced" on cards and on the island page for 60 days', function () {
    $island = liveIsland(['title' => ['en' => 'Cut Cay']]);

    $island->update(['sale_price' => 400000]);
    expect($island->priceChanges)->toHaveCount(1)->and((float) $island->priceChanges->first()->old_price)->toBe(500000.0);

    $this->get('/islands')->assertSee('Price reduced from USD 500,000', false);
    $this->get('/island/'.$island->slug)->assertSee('Price reduced from USD 500,000', false)->assertSee('Price history');

    $this->travel(61)->days();
    $this->get('/islands')->assertDontSee('Price reduced from');
    $this->get('/island/'.$island->slug)->assertDontSee('Price reduced from');
});

it('does not call a price rise or a first price a reduction', function () {
    $island = liveIsland();
    $island->update(['sale_price' => 600000]);
    expect($island->priceChanges)->toHaveCount(1);
    $this->get('/islands')->assertDontSee('Price reduced from');

    $noPrice = liveIsland(['sale_price' => null]);
    $noPrice->update(['sale_price' => 300000]);
    expect($noPrice->priceChanges)->toHaveCount(0);
});

it('shows price per hectare and sorts by it', function () {
    $dear = liveIsland(['title' => ['en' => 'Dear Cay'], 'sale_price' => 1000000, 'area_ha' => 10]); // 100,000 per ha
    $cheap = liveIsland(['title' => ['en' => 'Cheap Cay'], 'sale_price' => 500000, 'area_ha' => 50]); // 10,000 per ha
    liveIsland(['title' => ['en' => 'Rent Only'], 'sale_price' => null, 'listing_type' => 'rent', 'rent_price_night' => 900]);

    expect($cheap->pricePerHectare())->toBe(10000.0)->and(liveIsland(['area_ha' => 0])->pricePerHectare())->toBeNull();
    $this->get('/island/'.$cheap->slug)->assertSee('about USD 10,000 per hectare', false);

    $this->get('/islands?sort=ppha_asc')->assertSeeInOrder(['Cheap Cay', 'Dear Cay'])->assertDontSee('Rent Only');
});

// ---------- instant alerts ----------

it('emails instant saved searches the moment a matching listing goes live, and leaves daily ones to the digest', function () {
    Notification::fake();
    $instant = User::factory()->create();
    $daily = User::factory()->create();
    $other = User::factory()->create();
    SavedSearch::create(['user_id' => $instant->id, 'name' => 'PH', 'filters' => ['country' => 'PH'], 'email_alerts' => true, 'alert_frequency' => 'instant']);
    SavedSearch::create(['user_id' => $daily->id, 'name' => 'PH daily', 'filters' => ['country' => 'PH'], 'email_alerts' => true, 'alert_frequency' => 'daily']);
    SavedSearch::create(['user_id' => $other->id, 'name' => 'FJ', 'filters' => ['country' => 'FJ'], 'email_alerts' => true, 'alert_frequency' => 'instant']);

    SavedSearch::query()->update(['created_at' => now()->subDay()]); // so the daily digest sees the island as newer than the search
    $island = Island::factory()->create(['status' => 'pending', 'country_code' => 'PH']);
    Notification::assertNothingSent();

    $island->update(['status' => 'live', 'published_at' => now()]);

    Notification::assertSentTo($instant, NewIslandMatches::class);
    Notification::assertNotSentTo($daily, NewIslandMatches::class);
    Notification::assertNotSentTo($other, NewIslandMatches::class);

    // Not again when the live listing is edited.
    Notification::fake();
    $island->update(['tagline' => ['en' => 'New tagline']]);
    Notification::assertNothingSent();

    // The daily command does not repeat the instant one.
    $this->artisan('searches:alert')->assertSuccessful();
    Notification::assertNotSentTo($instant, NewIslandMatches::class);
    Notification::assertSentTo($daily, NewIslandMatches::class);
});

it('lets a user switch a saved search between daily and instant, only their own', function () {
    $user = User::factory()->create();
    $stranger = User::factory()->create();
    $mine = SavedSearch::create(['user_id' => $user->id, 'name' => 'Mine', 'filters' => [], 'alert_frequency' => 'daily']);

    $this->actingAs($user)->get('/account/searches')->assertSee('Daily email digest')->assertSee('Switch to instant');
    $this->actingAs($user)->patch("/account/searches/{$mine->id}", ['alert_frequency' => 'instant'])->assertRedirect();
    expect($mine->fresh()->alert_frequency)->toBe('instant');
    $this->actingAs($user)->get('/account/searches')->assertSee('Instant email for each new match');

    $this->actingAs($user)->patch("/account/searches/{$mine->id}", ['alert_frequency' => 'hourly'])->assertSessionHasErrors('alert_frequency');
    $this->actingAs($stranger)->patch("/account/searches/{$mine->id}", ['alert_frequency' => 'daily'])->assertNotFound();
    expect($mine->fresh()->alert_frequency)->toBe('instant');
});

// ---------- compare ----------

it('compares up to four islands', function () {
    $islands = collect(range(1, 5))->map(fn ($i) => liveIsland(['title' => ['en' => "Compare {$i}"]]));
    $query = $islands->map(fn ($i) => 'i[]='.$i->slug)->implode('&');

    $html = $this->get('/compare?'.$query)->assertOk()->getContent();

    expect(substr_count($html, 'Compare 1') + substr_count($html, 'Compare 2') + substr_count($html, 'Compare 3') + substr_count($html, 'Compare 4'))->toBeGreaterThanOrEqual(4)
        ->and($html)->not->toContain('Compare 5');
});

// ---------- landing pages ----------

it('serves a page per island type and per budget with its own title and only matching islands', function () {
    liveIsland(['title' => ['en' => 'Lake One'], 'island_type' => 'lake', 'sale_price' => 80000, 'listing_type' => 'sale']);
    liveIsland(['title' => ['en' => 'Ocean One'], 'island_type' => 'ocean', 'sale_price' => 900000, 'listing_type' => 'sale']);

    $this->get('/islands/type/lake')->assertOk()->assertSee('Lake private islands')->assertSee('Lake One')->assertDontSee('Ocean One');
    $this->get('/islands/type/volcano')->assertNotFound();

    $this->get('/buy/under/100000')->assertOk()->assertSee('Private islands for sale under USD 100,000', false)->assertSee('Lake One')->assertDontSee('Ocean One');
    $this->get('/buy/under/123')->assertNotFound();

    $this->get('/islands')->assertSee(route('islands.type', 'atoll'), false)->assertSee(route('islands.under', '250000'), false);
});

it('remembers recently viewed islands in the browser only', function () {
    $island = liveIsland(['title' => ['en' => 'Seen Cay']]);

    $this->get('/island/'.$island->slug)->assertSee('$store.recent.add', false)->assertSee('Seen Cay');
    $this->get('/')->assertSee('Recently viewed');
});
