<?php

use App\Actions\Islands\SearchIslands;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use App\Notifications\NewIslandMatches;
use Database\Seeders\CountrySeeder;
use Database\Seeders\GuideSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('filters islands by listing type, country, price and size', function () {
    $host = Host::factory()->create();
    $match = Island::factory()->create(['host_id' => $host->id, 'listing_type' => 'sale', 'country_code' => 'PH', 'sale_price' => 200000, 'area_ha' => 12]);
    Island::factory()->create(['host_id' => $host->id, 'listing_type' => 'rent', 'sale_price' => null, 'rent_price_night' => 500, 'country_code' => 'PH']);
    Island::factory()->create(['host_id' => $host->id, 'listing_type' => 'sale', 'country_code' => 'FJ', 'sale_price' => 200000, 'area_ha' => 12]);
    Island::factory()->create(['host_id' => $host->id, 'listing_type' => 'sale', 'country_code' => 'PH', 'sale_price' => 900000, 'area_ha' => 12]);
    Island::factory()->create(['host_id' => $host->id, 'listing_type' => 'sale', 'country_code' => 'PH', 'sale_price' => 200000, 'area_ha' => 1, 'status' => 'draft']);

    $ids = (new SearchIslands)([
        'listing' => 'sale', 'country' => 'PH', 'max_price' => 300000, 'min_ha' => 5,
    ])->pluck('id')->all();

    expect($ids)->toBe([$match->id]);
});

it('hides islands whose dates are blocked', function () {
    $free = Island::factory()->create(['listing_type' => 'rent']);
    $busy = Island::factory()->create(['listing_type' => 'rent']);
    $busy->availability()->create(['date_from' => '2030-06-01', 'date_to' => '2030-06-10', 'status' => 'booked']);

    $ids = (new SearchIslands)(['listing' => 'rent', 'check_in' => '2030-06-05', 'check_out' => '2030-06-08'])->pluck('id')->all();

    expect($ids)->toBe([$free->id]);
});

it('serves the listing pages and island detail', function () {
    $island = Island::factory()->create(['listing_type' => 'both']);

    $this->get('/islands')->assertOk()->assertSee($island->getTranslation('title', 'en'));
    $this->get('/buy?country=PH')->assertOk();
    $this->get('/rent')->assertOk();
    $this->get('/island/'.$island->slug)->assertOk()->assertSee('Send enquiry')->assertSee('Request to book')->assertSee('application/ld+json', false);
    $this->get('/island/nope')->assertNotFound();
});

it('does not show non-live islands', function () {
    $draft = Island::factory()->create(['status' => 'draft']);

    $this->get('/island/'.$draft->slug)->assertNotFound();
});

it('saves an enquiry and queues emails to host and admin', function () {
    Mail::fake();
    $island = Island::factory()->create(['listing_type' => 'sale']);

    $this->post(route('enquiries.store', $island->slug), [
        'type' => 'buy', 'name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Is this still available please?',
    ])->assertRedirect()->assertSessionHas('status');

    expect(Enquiry::count())->toBe(1);
    Mail::assertQueued(EnquiryReceived::class, 2);
});

it('requires dates for a rent request', function () {
    $island = Island::factory()->create(['listing_type' => 'rent']);

    $this->post(route('enquiries.store', $island->slug), ['type' => 'rent', 'name' => 'Ana', 'email' => 'a@example.test', 'message' => 'Looking to stay a week'])
        ->assertSessionHasErrors(['check_in', 'check_out']);
});

it('toggles favourites for logged-in users only', function () {
    $island = Island::factory()->create();
    $user = User::factory()->create();

    $this->post(route('favourites.toggle', $island->slug))->assertRedirect('/login');

    $this->actingAs($user)->post(route('favourites.toggle', $island->slug))->assertOk();
    expect($user->favourites()->count())->toBe(1);

    $this->actingAs($user)->post(route('favourites.toggle', $island->slug));
    expect($user->favourites()->count())->toBe(0);
});

it('converts prices with the chosen currency', function () {
    $island = Island::factory()->create(['listing_type' => 'sale', 'sale_price' => 100000, 'sale_currency' => 'USD']);

    $this->get('/currency/EUR')->assertRedirect();
    $this->get('/island/'.$island->slug)->assertSee('EUR 92,000');
    $this->get('/currency/XXX')->assertNotFound();
});

it('registers and logs in a visitor', function () {
    $this->post('/register', ['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'correct-horse-battery', 'password_confirmation' => 'correct-horse-battery'])->assertRedirect('/');
    expect(User::firstWhere('email', 'ana@example.test')->hasRole('user'))->toBeTrue();
    $this->post('/logout');
    $this->post('/login', ['email' => 'ana@example.test', 'password' => 'correct-horse-battery'])->assertRedirect('/');
    $this->assertAuthenticated();
});

it('renders supporting pages and a 404', function () {
    foreach (['/', '/hosts', '/faq', '/about', '/contact', '/terms', '/privacy', '/compare', '/login', '/register'] as $url) {
        $this->get($url)->assertOk();
    }
    $this->get('/definitely-missing')->assertNotFound();
});

it('sends a reset link without revealing whether the email exists', function () {
    $user = User::factory()->create(['email' => 'real@example.test']);

    $a = $this->post('/forgot-password', ['email' => 'real@example.test']);
    $b = $this->post('/forgot-password', ['email' => 'nobody@example.test']);

    expect($a->getSession()->get('status'))->toBe($b->getSession()->get('status'));
    $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nobody@example.test']);
});

it('resets a password with a valid token', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'a-brand-new-password', 'password_confirmation' => 'a-brand-new-password'])
        ->assertRedirect(route('login'));

    expect(Hash::check('a-brand-new-password', $user->fresh()->password))->toBeTrue();
});

it('saves a search and emails only about newer matches', function () {
    Notification::fake();
    $user = User::factory()->create();
    Island::factory()->create(['listing_type' => 'sale', 'country_code' => 'PH', 'published_at' => now()->subDay()]);

    $this->actingAs($user)->post('/account/searches', ['name' => 'PH sale', 'listing' => 'sale', 'country' => 'PH', 'email_alerts' => 1])->assertRedirect(route('searches.index'));
    $saved = $user->savedSearches()->first();
    expect($saved->filters)->toBe(['listing' => 'sale', 'country' => 'PH']);

    $this->artisan('searches:alert')->assertSuccessful();
    Notification::assertNothingSent();

    Island::factory()->create(['listing_type' => 'sale', 'country_code' => 'PH', 'published_at' => now()->addMinute()]);
    $this->travel(1)->hours();
    $this->artisan('searches:alert')->assertSuccessful();
    Notification::assertSentTo($user, NewIslandMatches::class);
});

it('returns the closest islands for the near-you strip', function () {
    $near = Island::factory()->create(['lat' => 14.6, 'lng' => 121.0]);
    $far = Island::factory()->create(['lat' => -17.7, 'lng' => 178.0]);

    $html = $this->get('/islands-near?lat=14.5&lng=121.1')->assertOk()->getContent();

    expect(strpos($html, $near->slug))->toBeLessThan(strpos($html, $far->slug));
    $this->get('/islands-near?lat=999&lng=0')->assertSessionHasErrors('lat');
});

it('shows guides and map markers for every match, not just page one', function () {
    $this->seed(GuideSeeder::class);
    Island::factory(15)->create(['listing_type' => 'sale']);

    $this->get('/guides')->assertOk()->assertSee('Buying an island in the Philippines');
    $this->get('/guides/buying-an-island-in-the-philippines')->assertOk()->assertSee('Torrens');
    $this->get('/guides/nope')->assertNotFound();

    $page = $this->get('/buy')->assertOk()->getContent();
    expect(substr_count($page, '\u0022slug\u0022:'))->toBe(15);
});

it('only exposes Google login when configured', function () {
    expect(Route::has('auth.google'))->toBeFalse();
    $this->get('/login')->assertOk()->assertDontSee('Continue with Google');
});
