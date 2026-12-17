<?php

use App\Filament\Resources\CallbackRequests\CallbackRequestResource;
use App\Filament\Resources\CallbackRequests\Pages\ListCallbackRequests;
use App\Filament\Resources\ScamAlerts\Pages\ManageScamAlerts;
use App\Models\CallbackRequest;
use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Models\Host;
use App\Models\Island;
use App\Models\Review;
use App\Models\ScamAlert;
use App\Models\User;
use App\Notifications\CallbackRequested;
use App\Notifications\EnquiryUnanswered;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function finalHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

// ---------- island page additions ----------

it('shows the site-visit date, guest notes, monthly price and seasonal prices on the island page', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'rent', 'rent_price_night' => 500, 'rent_price_month' => 9000, 'rent_currency' => 'USD',
        'site_visited_on' => '2026-11-03', 'guest_info' => "Bring sun cream.\nNearest clinic: Coron, 40 minutes by boat."]);
    $island->seasonalPrices()->create(['label' => 'High season', 'date_from' => '2027-12-15', 'date_to' => '2028-01-10', 'price_night' => 800]);

    $this->get('/island/'.$island->slug)->assertSee('Site visited Nov 2026')->assertSee('Before you go')->assertSee('Nearest clinic: Coron')->assertSee('Long stay: USD 9,000 per month')
        ->assertSee('High season: 15 Dec 2027 to 10 Jan 2028, USD 800.00 / night'); // (the cost link is on the buy card, checked below)

    $plain = Island::factory()->create(['status' => 'live', 'site_visited_on' => null, 'guest_info' => null, 'rent_price_month' => null]);
    $this->get('/island/'.$plain->slug)->assertDontSee('Site visited')->assertDontSee('Before you go')->assertDontSee('Long stay');
});

it('labels reviews as verified because only people with a completed enquiry can write one', function () {
    $island = Island::factory()->create(['status' => 'live']);
    Review::create(['island_id' => $island->id, 'user_id' => User::factory()->create(['name' => 'Rita'])->id, 'rating' => 5, 'body' => 'Wonderful stay', 'status' => 'approved']);

    $this->get('/island/'.$island->slug)->assertSee('Rita')->assertSee('verified: completed an enquiry with the host');
});

it('lets a host set a monthly price, guest notes, and seasonal prices, and see a price hint while pricing', function () {
    $host = finalHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'draft', 'listing_type' => 'both', 'country_code' => 'PH', 'area_ha' => 10, 'island_type' => 'ocean']);
    foreach (range(1, 6) as $i) {
        Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'country_code' => 'PH', 'island_type' => 'ocean', 'sale_currency' => 'USD', 'sale_price' => 1_000_000, 'area_ha' => 10]);
    }

    $this->actingAs($host->user)->get(route('host.islands.wizard', [$island, 4]))->assertOk()->assertSee('Similar listings ask about')->assertSee('Price per month');
    $this->actingAs($host->user)->post(route('host.islands.wizard.save', [$island, 4]), ['sale_price' => 900000, 'sale_currency' => 'USD', 'rent_price_night' => 400, 'rent_price_month' => 8000, 'rent_currency' => 'USD'])->assertSessionHasNoErrors();
    $this->actingAs($host->user)->post(route('host.islands.wizard.save', [$island, 5]), ['description' => str_repeat('A long honest description. ', 6), 'guest_info' => 'Bring water shoes.'])->assertSessionHasNoErrors();
    expect((float) $island->fresh()->rent_price_month)->toBe(8000.0)->and($island->fresh()->guest_info)->toBe('Bring water shoes.');

    $this->actingAs($host->user)->post(route('host.seasons.store', $island), ['label' => 'Peak', 'date_from' => '2027-12-20', 'date_to' => '2028-01-05', 'price_night' => 650])->assertRedirect();
    $this->actingAs($host->user)->post(route('host.seasons.store', $island), ['label' => 'Bad', 'date_from' => '2027-12-20', 'date_to' => '2027-12-01', 'price_night' => 650])->assertSessionHasErrors('date_to');
    $this->actingAs($host->user)->get(route('host.availability', $island))->assertSee('Peak');
    $season = $island->seasonalPrices()->firstOrFail();

    $stranger = finalHost();
    $this->actingAs($stranger->user)->delete(route('host.seasons.destroy', [$island, $season]))->assertForbidden();
    $this->actingAs($host->user)->delete(route('host.seasons.destroy', [$island, $season]))->assertRedirect();
    expect($island->seasonalPrices()->count())->toBe(0);

    foreach (range(1, 12) as $i) {
        $island->seasonalPrices()->create(['label' => "S{$i}", 'date_from' => '2028-01-01', 'date_to' => '2028-01-02', 'price_night' => 100]);
    }
    $this->actingAs($host->user)->post(route('host.seasons.store', $island), ['label' => 'Thirteenth', 'date_from' => '2028-02-01', 'date_to' => '2028-02-02', 'price_night' => 100])->assertStatus(422);
});

// ---------- cost calculator ----------

it('offers a cost calculator that makes no claims about local taxes and takes the price from the island page', function () {
    $forSale = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 640000]);
    $this->get('/island/'.$forSale->slug)->assertSee('Estimate the total cost of owning it')->assertSee('price=640000', false);
    $this->get('/cost-calculator')->assertOk()->assertSee('ask an independent local lawyer')->assertSee('Nothing here is saved or sent anywhere');
    $this->get('/cost-calculator?price=750000')->assertSee('price: 750000', false);
    $this->get('/cost-calculator?price=<script>alert(1)</script>')->assertDontSee('<script>alert', false);
});

// ---------- chase unanswered enquiries ----------

it('reminds the host after three days and our team after seven, once each, and never for answered, held or report messages', function () {
    Notification::fake();
    $host = finalHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    $old = Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'status' => 'new', 'created_at' => now()->subDays(4)]);
    $ancient = Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'status' => 'new', 'created_at' => now()->subDays(9)]);
    $fresh = Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'status' => 'new', 'created_at' => now()->subDay()]);
    $answered = Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'status' => 'new', 'created_at' => now()->subDays(5)]);
    EnquiryReply::create(['enquiry_id' => $answered->id, 'user_id' => $host->user_id, 'body' => 'Hello']);
    Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'report', 'status' => 'new', 'created_at' => now()->subDays(9)]);
    Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'status' => 'flagged', 'created_at' => now()->subDays(9)]);

    $this->artisan('enquiries:chase')->expectsOutputToContain('Hosts reminded: 2, team told: 1')->assertSuccessful();
    Notification::assertSentTo($host->user, EnquiryUnanswered::class, 2);
    expect($old->fresh()->chased_at)->not->toBeNull()->and($old->fresh()->escalated_at)->toBeNull()->and($ancient->fresh()->escalated_at)->not->toBeNull()->and($fresh->fresh()->chased_at)->toBeNull()->and($answered->fresh()->chased_at)->toBeNull();

    $this->artisan('enquiries:chase')->expectsOutputToContain('Hosts reminded: 0, team told: 0'); // not again
    $this->travel(4)->days();
    $this->artisan('enquiries:chase')->expectsOutputToContain('Hosts reminded: 1, team told: 1'); // `old` is now seven days old; `fresh` gets its first reminder
});

// ---------- call-back requests ----------

it('records a call-back request, tells our team, and validates the phone number', function () {
    Notification::fake();
    $ok = ['name' => 'Lena', 'email' => 'lena@example.test', 'phone' => '+63 917 000 0000', 'topic' => 'buying', 'preferred_time' => 'Evenings, Manila time', 'message' => 'Questions about title.'];

    $this->get('/contact')->assertSee('We will call you')->assertSee('Request a call');
    $this->post(route('callback.store'), $ok)->assertRedirect()->assertSessionHas('status');

    $request = CallbackRequest::firstOrFail();
    expect($request->phone)->toBe('+63 917 000 0000')->and($request->status)->toBe('new');
    Notification::assertSentOnDemand(CallbackRequested::class);

    foreach ([['phone' => 'call me maybe'], ['topic' => 'nonsense'], ['email' => 'nope'], ['name' => '']] as $bad) {
        $this->post(route('callback.store'), $bad + $ok)->assertSessionHasErrors(array_keys($bad));
    }
    expect(CallbackRequest::count())->toBe(1);
});

it('keeps call-back requests from moderators, and lets admins work through them', function () {
    $request = CallbackRequest::create(['name' => 'Lena', 'email' => 'l@example.test', 'phone' => '+63 900 000', 'topic' => 'other']);

    $this->actingAs(tap(User::factory()->create(), fn ($u) => $u->assignRole('moderator')));
    expect(CallbackRequestResource::canViewAny())->toBeFalse();
    auth()->logout();

    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
    Livewire::actingAs($admin)->test(ListCallbackRequests::class)->assertCanSeeTableRecords([$request])->callTableAction('done', $request);
    expect($request->fresh()->status)->toBe('done');
});

// ---------- scam alerts ----------

it('publishes the scam alerts the team chooses, and only those', function () {
    ScamAlert::create(['title' => 'Fake deposit requests', 'body' => 'Someone asks for a deposit before you see the island.', 'is_published' => true]);
    ScamAlert::create(['title' => 'Secret draft alert', 'body' => 'Not yet.', 'is_published' => false]);

    $this->get('/scam-alerts')->assertOk()->assertSee('Fake deposit requests')->assertSee('never send a deposit')->assertDontSee('Secret draft alert');
    $this->get('/how-we-verify')->assertSee(route('scam-alerts'), false);
    ScamAlert::query()->delete();
    $this->get('/scam-alerts')->assertSee('No alerts published right now');

    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
    Livewire::actingAs($admin)->test(ManageScamAlerts::class)->assertOk();
});
