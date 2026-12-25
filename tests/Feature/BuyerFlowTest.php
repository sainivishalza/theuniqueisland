<?php

use App\Actions\Alerts\HotBuyerAlert;
use App\Models\CallbackRequest;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\Task;
use App\Notifications\HotBuyerFound;
use App\Settings\SiteSettings;
use App\Support\Slots;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $site = app(SiteSettings::class);
    $site->contact_email = 'team@example.test';
    $site->save();
    config(['agent.alert_email' => 'owner@example.test']);
    Mail::fake();
    Notification::fake();
    $this->island = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'region' => 'Palawan', 'title' => ['en' => 'Coral Key'], 'listing_type' => 'sale', 'sale_price' => 450000, 'sale_currency' => 'USD', 'published_at' => now()]);
});

function hotAlerts(): Collection
{
    return Notification::sent(new AnonymousNotifiable, HotBuyerFound::class);
}

// ---------- hot buyer alerts ----------

it('alerts the owner at once about a serious enquiry, but not about a thin one', function () {
    $thin = ['type' => 'buy', 'name' => 'Tom', 'email' => 'tom@example.test', 'message' => 'Hello, is it available?'];
    $this->post(route('enquiries.store', $this->island->slug), $thin)->assertRedirect();
    Notification::assertNothingSent();

    $serious = ['type' => 'buy', 'name' => 'Ana Lopez', 'email' => 'ana@example.test', 'phone' => '+63 917 111 2222',
        'message' => 'We would like to visit next month and talk about the price, the title and how financing works for foreign buyers in the Philippines.'];
    $this->post(route('enquiries.store', $this->island->slug), $serious)->assertRedirect();

    Notification::assertSentOnDemand(HotBuyerFound::class, function (HotBuyerFound $n, $channels, $notifiable) {
        $mail = $n->toMail($notifiable);

        return $notifiable->routes['mail'] === 'owner@example.test' && str_contains($mail->subject, 'call Ana Lopez now') && str_contains((string) $mail->render(), '+63 917 111 2222');
    });
});

it('always alerts about an offer, once, and never about a report or a held scam message', function () {
    $offer = ['type' => 'offer', 'name' => 'Sam', 'email' => 'sam@example.test', 'offer_amount' => 400000, 'offer_currency' => 'USD', 'message' => 'I would like to make an offer on Coral Key.'];
    $this->post(route('enquiries.store', $this->island->slug), $offer)->assertRedirect();
    Notification::assertSentOnDemandTimes(HotBuyerFound::class, 1);

    $enquiry = Enquiry::latest('id')->first();
    app(HotBuyerAlert::class)->enquiry($enquiry);
    Notification::assertSentOnDemandTimes(HotBuyerFound::class, 1); // the same offer does not alert twice

    $report = Enquiry::create(['island_id' => $this->island->id, 'type' => 'report', 'name' => 'X', 'email' => 'x@example.test', 'message' => 'This listing looks wrong to me, please check it.', 'offer_amount' => 1, 'offer_currency' => 'USD']);
    expect(app(HotBuyerAlert::class)->enquiry($report))->toBeFalse();
});

it('alerts about a call-back about buying, and when a deal reaches the offer stage, and can be switched off', function () {
    $this->post(route('callback.store'), ['name' => 'Lena', 'email' => 'lena@example.test', 'phone' => '+63 917 000 0000', 'topic' => 'buying'])->assertRedirect();
    Notification::assertSentOnDemandTimes(HotBuyerFound::class, 1);

    $deal = Deal::create(['island_id' => $this->island->id, 'buyer_name' => 'Ana', 'buyer_email' => 'ana@example.test', 'stage' => 'lead', 'currency' => 'USD']);
    $deal->moveForwardTo('viewing', 'test');
    Notification::assertSentOnDemandTimes(HotBuyerFound::class, 1); // viewing from the deal chat has its own email
    $deal->moveForwardTo('offer', 'test');
    Notification::assertSentOnDemandTimes(HotBuyerFound::class, 2);

    config(['agent.hot_buyer_alerts' => false]);
    $this->post(route('callback.store'), ['name' => 'Mo', 'email' => 'mo@example.test', 'phone' => '+63 917 000 0001', 'topic' => 'buying'])->assertRedirect();
    Notification::assertSentOnDemandTimes(HotBuyerFound::class, 2);
});

// ---------- viewings booked on the island page ----------

it('lets a buyer book a video call on the island page: the slot is taken, a task is made and the owner alerted', function () {
    $slot = array_key_first(Slots::open());
    $this->get(route('islands.show', $this->island->slug))->assertOk()->assertSee('See this island before you decide')->assertSee('Book my call');

    $this->post(route('islands.viewing', $this->island->slug), ['mode' => 'video', 'slot' => $slot, 'name' => 'Ana', 'email' => 'ana@example.test', 'phone' => '+63 917 111 2222'])
        ->assertRedirect()->assertSessionHas('viewing_status');

    $booking = CallbackRequest::firstOrFail();
    expect($booking->island_id)->toBe($this->island->id)->and($booking->topic)->toBe('walkthrough')->and($booking->slot)->toBe($slot)->and($booking->deal_id)->toBeNull();
    expect(Task::where('title', 'like', 'Call Ana at%')->exists())->toBeTrue()->and(Slots::open())->not->toHaveKey($slot);
    expect(hotAlerts())->toHaveCount(1);

    // The same slot cannot be booked twice.
    $this->post(route('islands.viewing', $this->island->slug), ['mode' => 'video', 'slot' => $slot, 'name' => 'Bo', 'email' => 'bo@example.test', 'phone' => '+63 917 111 3333'])->assertSessionHasErrors('slot');
});

it('joins a visit booking to the buyer\'s open deal and moves the deal to Viewing', function () {
    $deal = Deal::create(['island_id' => $this->island->id, 'buyer_name' => 'Ana', 'buyer_email' => 'Ana@Example.test', 'stage' => 'lead', 'currency' => 'USD']);
    $slot = array_key_first(Slots::open());
    $day = today()->addDays(20)->toDateString();

    $this->post(route('islands.viewing', $this->island->slug), ['mode' => 'visit', 'name' => 'Ana', 'email' => 'ana@example.test', 'phone' => '+63 917 111 2222'])->assertSessionHasErrors(['slot', 'visit_on']);
    $this->post(route('islands.viewing', $this->island->slug), ['mode' => 'visit', 'slot' => $slot, 'visit_on' => $day, 'name' => 'Ana', 'email' => 'ana@example.test', 'phone' => '+63 917 111 2222'])->assertSessionHasNoErrors();

    $booking = CallbackRequest::firstOrFail();
    expect($booking->deal_id)->toBe($deal->id)->and($booking->topic)->toBe('trip')->and($booking->visit_on->toDateString())->toBe($day);
    $deal->refresh();
    expect($deal->stage)->toBe('viewing')->and($deal->viewing_mode)->toBe('visit')->and($deal->viewing_options)->toContain($day);
    expect(DealMessage::where('deal_id', $deal->id)->where('body', 'like', '%from the island page%')->exists())->toBeTrue();
});

it('hides the booking form when it is switched off', function () {
    config(['agent.viewing_on_island_page' => false]);
    $this->get(route('islands.show', $this->island->slug))->assertOk()->assertDontSee('Book my call');
    $this->post(route('islands.viewing', $this->island->slug), ['mode' => 'video'])->assertNotFound();
});

// ---------- country and region pages for search engines ----------

it('gives each country a page with a search-friendly title, structured data and links to its regions', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'region' => 'Palawan', 'title' => ['en' => 'Reef Cay'], 'listing_type' => 'sale', 'sale_price' => 300000, 'sale_currency' => 'USD', 'published_at' => now()]);
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'region' => 'Cebu', 'title' => ['en' => 'Lone Cay'], 'listing_type' => 'sale', 'sale_price' => 200000, 'sale_currency' => 'USD', 'published_at' => now()]);

    $page = $this->get(route('countries.show', 'ph'))->assertOk()->assertSee('<title>Private islands for sale in Philippines', false)
        ->assertSee('"@type":"ItemList"', false)->assertSee(route('islands.show', $this->island->slug), false)
        ->assertSee(route('countries.region', ['ph', 'palawan']), false)->assertDontSee(route('countries.region', ['ph', 'cebu']), false); // one island is not enough for a page

    $this->get(route('countries.region', ['ph', 'palawan']))->assertOk()->assertSee('Private islands in Palawan, Philippines')->assertSee('Coral Key')->assertSee('Reef Cay')->assertDontSee('Lone Cay')
        ->assertSee('"@type":"BreadcrumbList"', false);
    $this->get(route('countries.region', ['ph', 'cebu']))->assertNotFound();
    $this->get(route('countries.region', ['ph', 'nowhere']))->assertNotFound();

    $this->artisan('sitemap:generate')->assertSuccessful();
    expect(file_get_contents(public_path('sitemap.xml')))->toContain(route('countries.region', ['ph', 'palawan']));
});
