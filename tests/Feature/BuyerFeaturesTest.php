<?php

use App\Jobs\NotifyPriceDrop;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use App\Notifications\PriceDropped;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function priced(array $attrs = []): Island
{
    return Island::factory()->create($attrs + ['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 1_000_000, 'sale_currency' => 'USD']);
}

// ---------- notes ----------

it('keeps a private note on a saved island, only for its owner, and only on islands they saved', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $island = priced();
    $user->favourites()->attach($island->id);
    $other->favourites()->attach($island->id);

    $this->actingAs($user)->patch(route('favourites.note', $island->slug), ['note' => '  Ask about the dock  '])->assertRedirect()->assertSessionHas('status');
    $this->actingAs($user)->get(route('favourites.index'))->assertSee('Ask about the dock');
    $this->actingAs($other)->get(route('favourites.index'))->assertDontSee('Ask about the dock');

    $this->actingAs($user)->patch(route('favourites.note', $island->slug), ['note' => ''])->assertRedirect();
    $this->actingAs($user)->get(route('favourites.index'))->assertDontSee('Ask about the dock');

    $unsaved = priced();
    $this->actingAs($user)->patch(route('favourites.note', $unsaved->slug), ['note' => 'x'])->assertNotFound();
    $this->actingAs($user)->patch(route('favourites.note', $island->slug), ['note' => str_repeat('a', 501)])->assertSessionHasErrors('note');
    auth()->logout();
    $this->patch(route('favourites.note', $island->slug), ['note' => 'x'])->assertRedirect(route('login'));
});

// ---------- price drop alerts ----------

it('emails people who saved an island when its price drops, at most once a week each', function () {
    Notification::fake();
    $island = priced();
    $fan = User::factory()->create();
    $off = User::factory()->create(['price_alerts' => false]);
    $stranger = User::factory()->create();
    $fan->favourites()->attach($island->id);
    $off->favourites()->attach($island->id);

    $island->update(['sale_price' => 900_000]);

    Notification::assertSentTo($fan, PriceDropped::class, fn ($n) => $n->oldPrice === 1_000_000.0 && $n->newPrice === 900_000.0);
    Notification::assertNotSentTo($off, PriceDropped::class);
    Notification::assertNotSentTo($stranger, PriceDropped::class);

    Notification::fake();
    $island->update(['sale_price' => 800_000]); // another cut the same week
    Notification::assertNothingSent();

    $this->travel(8)->days();
    $island->update(['sale_price' => 700_000]);
    Notification::assertSentTo($fan, PriceDropped::class);
});

it('does not email for a price rise, a tiny cut, or an island that is not live', function () {
    Notification::fake();
    $fan = User::factory()->create();
    $island = priced();
    $fan->favourites()->attach($island->id);

    $island->update(['sale_price' => 1_200_000]);
    $island->update(['sale_price' => 1_195_000]); // 0.4% cut
    Notification::assertNothingSent();

    $paused = priced(['status' => 'paused']);
    $fan->favourites()->attach($paused->id);
    $paused->update(['sale_price' => 500_000]);
    Notification::assertNothingSent();

    Queue::fake();
    $island->update(['sale_price' => 100_000]);
    Queue::assertPushed(NotifyPriceDrop::class, fn ($j) => $j->newPrice === 100_000.0);
});

it('lets a person turn price emails off and on from the favourites page', function () {
    $user = User::factory()->create()->fresh(); // the database default (on) is loaded

    $this->actingAs($user)->get(route('favourites.index'))->assertSee('price drops:')->assertSee('On');
    $this->actingAs($user)->patch(route('favourites.alerts'), ['price_alerts' => 0])->assertRedirect()->assertSessionHas('status', 'Price emails are off.');
    expect($user->fresh()->price_alerts)->toBeFalse();
    $this->actingAs($user)->patch(route('favourites.alerts'), ['price_alerts' => 1]);
    expect($user->fresh()->price_alerts)->toBeTrue();
    $this->actingAs($user)->patch(route('favourites.alerts'), ['price_alerts' => 'maybe'])->assertSessionHasErrors('price_alerts');
});

// ---------- offers ----------

it('records an offer as an enquiry, shows it to the host with how it compares to the asking price, and says no money is taken', function () {
    Mail::fake();
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = priced(['host_id' => $host->id, 'sale_price' => 1_000_000]);

    $this->get('/island/'.$island->slug)->assertSee('Make an offer')->assertSee('not binding and no money is taken here');

    $this->post(route('enquiries.store', $island->slug), ['type' => 'offer', 'name' => 'Omar', 'email' => 'omar@example.test', 'message' => 'I would like to make an offer on it.', 'offer_amount' => '850000', 'offer_currency' => 'USD'])->assertRedirect()->assertSessionHas('status');

    $enquiry = Enquiry::firstOrFail();
    expect($enquiry->type)->toBe('offer')->and((float) $enquiry->offer_amount)->toBe(850000.0)->and($enquiry->offer_currency)->toBe('USD');
    Mail::assertQueued(EnquiryReceived::class, fn ($m) => $m->hasTo($host->user->email) && str_contains((string) $m->render(), 'USD 850,000'));
    $this->actingAs($host->user)->get(route('host.enquiries'))->assertSee('Offer: USD 850,000')->assertSee('85% of the asking price');
});

it('needs an amount and a supported currency for an offer, and ignores them on other enquiries', function () {
    $island = priced();
    $base = ['name' => 'Omar', 'email' => 'omar@example.test', 'message' => 'I would like to make an offer on it.'];

    $this->post(route('enquiries.store', $island->slug), $base + ['type' => 'offer'])->assertSessionHasErrors('offer_amount');
    $this->post(route('enquiries.store', $island->slug), $base + ['type' => 'offer', 'offer_amount' => '-5', 'offer_currency' => 'USD'])->assertSessionHasErrors('offer_amount');
    $this->post(route('enquiries.store', $island->slug), $base + ['type' => 'offer', 'offer_amount' => '5000', 'offer_currency' => 'XXX'])->assertSessionHasErrors('offer_currency');
    $this->post(route('enquiries.store', $island->slug), $base + ['type' => 'offer', 'offer_amount' => '5000'])->assertSessionHasErrors('offer_currency');
    expect(Enquiry::count())->toBe(0);

    $this->post(route('enquiries.store', $island->slug), $base + ['type' => 'buy'])->assertRedirect()->assertSessionDoesntHaveErrors();
    expect(Enquiry::first()->offer_amount)->toBeNull();
});

it('holds an offer with scam wording like any other enquiry', function () {
    Mail::fake();
    $island = priced();

    $this->post(route('enquiries.store', $island->slug), ['type' => 'offer', 'name' => 'Sam', 'email' => 'sam@example.test', 'message' => 'I pay by Western Union and bitcoin right now', 'offer_amount' => '5000', 'offer_currency' => 'USD'])->assertRedirect();

    expect(Enquiry::first()->status)->toBe('flagged');
    Mail::assertNotQueued(EnquiryReceived::class, fn ($m) => $m->hasTo($island->host->user->email));
});
