<?php

use App\Actions\Deals\AskBrokerReview;
use App\Models\BrokerReview;
use App\Models\Deal;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\QaSignup;
use App\Models\User;
use App\Models\WantedPost;
use App\Notifications\BrokerReviewRequest;
use App\Settings\PanelSettings;
use App\Support\CommissionForecast;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Spatie\ResponseCache\Facades\ResponseCache;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->host = Host::factory()->create(['status' => 'approved', 'display_name' => 'Reef Brokers', 'commission_percent' => 5]);
    $this->island = Island::factory()->create(['host_id' => $this->host->id, 'status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Coral Key'], 'slug' => 'coral-key', 'listing_type' => 'sale', 'sale_price' => 1000000, 'sale_currency' => 'USD', 'is_demo' => false]);
});

function panels(array $values): void
{
    $panels = app(PanelSettings::class);
    foreach ($values as $key => $value) {
        $panels->{$key} = $value;
    }
    $panels->save();
}

it('gives the buyer guide PDF only after an email, and adds the address to the newsletter unconfirmed', function () {
    $this->get('/buyer-guide')->assertOk()->assertSee('How to buy a private island')->assertDontSee('Download the guide (PDF)');
    $this->get('/buyer-guide/download')->assertForbidden();

    $this->post('/buyer-guide', ['email' => 'Ana@Example.test'])->assertRedirect('/buyer-guide');
    expect(NewsletterSubscriber::sole())->email->toBe('ana@example.test')->source->toBe('buyer-guide')->confirmed_at->toBeNull();
    $this->get('/buyer-guide')->assertSee('Download the guide (PDF)');
    $pdf = $this->get('/buyer-guide/download')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF');

    panels(['buyer_guide_pdf' => false]);
    $this->get('/buyer-guide')->assertNotFound();
});

it('takes live Q&A sign-ups only while the page is on, once per address and session', function () {
    $this->get('/live-qa')->assertNotFound();
    panels(['live_qa' => true, 'live_qa_on' => now()->addDays(10)->setTime(15, 0)->toDateTimeString(), 'live_qa_note' => 'Topic: buying in the Philippines']);
    $this->get('/live-qa')->assertOk()->assertSee('Next session')->assertSee('Topic: buying in the Philippines');
    $this->post('/live-qa', ['name' => 'Ana', 'email' => 'ana@example.test', 'question' => 'Can foreigners buy?'])->assertRedirect();
    $this->post('/live-qa', ['name' => 'Ana R', 'email' => 'ANA@example.test'])->assertRedirect();
    expect(QaSignup::sole())->name->toBe('Ana R')->session_on->toDateString()->toBe(now()->addDays(10)->toDateString());
});

it('shows the investor, press and trip planner pages and llms.txt', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Rental Cay'], 'listing_type' => 'both', 'sale_price' => 900000, 'rent_price_night' => 900, 'is_demo' => false]);
    $this->get('/investors')->assertOk()->assertSee('Rental Cay');
    $this->get('/press')->assertOk()->assertSee('Live listings');
    $this->island->update(['nearest_airport' => 'Puerto Princesa', 'airport_distance_km' => 40]);
    $this->get('/trip-planner?island=coral-key')->assertOk()->assertSee('Puerto Princesa')->assertSee('Book a viewing time');
    $this->get('/trip-planner?island=nope')->assertOk()->assertDontSee('Book a viewing time');
    $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('# The Unique Island')->assertSee('Philippines');

    Page::create(['slug' => 'can-you-buy', 'kind' => 'guide', 'is_published' => true, 'title' => ['en' => 'Can you buy an island'], 'blocks' => []]);
    Island::factory()->create(['status' => 'live', 'country_code' => 'FJ', 'is_demo' => true]);
    $this->app['cache']->flush();
    ResponseCache::clear();
    $here = Island::live()->where('country_code', 'PH')->where('is_demo', false);
    $ph = '/ph): '.(clone $here)->whereIn('listing_type', ['sale', 'both'])->count().' for sale, '.(clone $here)->whereIn('listing_type', ['rent', 'both'])->count().' to rent';
    $this->get('/llms.txt')->assertSee('Can you buy an island')->assertSee($ph)->assertSee('how-we-verify')->assertDontSee('countries/fj');
});

it('shows the best offers date, building rules, WhatsApp share and checklist links on an island page', function () {
    $this->island->update(['offers_by' => now()->addDays(20)->toDateString(), 'building_rules' => 'Up to two storeys, 30 m from the shore.']);
    $this->get('/island/coral-key')->assertOk()->assertSee('Best offers by')->assertSee('Up to two storeys, 30 m from the shore.')
        ->assertSee('Share on WhatsApp')->assertSee('due-diligence?island=coral-key', false)->assertSee('trip-planner?island=coral-key', false);
    $this->island->update(['offers_by' => now()->subDay()->toDateString()]);
    $this->get('/island/coral-key')->assertDontSee('Best offers by');
});

it('marks a wanted post as open to a group buy', function () {
    $this->post('/wanted', ['name' => 'Ana', 'email' => 'ana@example.test', 'listing_type' => 'sale', 'currency' => 'USD', 'description' => 'A small island in the Philippines for three families.', 'consent' => '1', 'co_buy' => '1'])->assertRedirect();
    $post = WantedPost::sole();
    expect($post->co_buy)->toBeTrue();
    $post->update(['status' => 'approved', 'approved_at' => now()]);
    $this->get('/wanted')->assertSee('Open to a group buy');
});

it('lets a verified buyer see private listings without the private link, only while that is switched on', function () {
    Island::factory()->create(['status' => 'live', 'is_private' => true, 'slug' => 'hidden-cay', 'title' => ['en' => 'Hidden Cay'], 'is_demo' => false]);
    $buyer = User::factory()->create();
    $this->actingAs($buyer)->get('/island/hidden-cay')->assertNotFound();
    $buyer->forceFill(['verified_buyer_at' => now()])->save();
    $this->actingAs($buyer)->get('/island/hidden-cay')->assertOk()->assertSee('Hidden Cay');
    panels(['verified_buyers_see_private' => false]);
    $this->actingAs($buyer)->get('/island/hidden-cay')->assertNotFound();
});

it('asks the buyer of a closed deal for a broker review once, and shows it only after approval', function () {
    Notification::fake();
    $deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $this->host->id, 'buyer_name' => 'Ana', 'buyer_email' => 'ana@example.test', 'stage' => 'closed', 'currency' => 'USD']);
    expect(app(AskBrokerReview::class)($deal))->toBeTrue()->and(app(AskBrokerReview::class)($deal->fresh()))->toBeFalse();
    Notification::assertSentOnDemandTimes(BrokerReviewRequest::class, 1);

    $url = URL::temporarySignedRoute('deal.review', now()->addDay(), ['deal' => $deal->id]);
    $this->get($url)->assertOk()->assertSee('How did Reef Brokers do?');
    $this->post($url, ['name' => 'Ana R', 'rating' => 5, 'body' => 'Quick and honest.'])->assertRedirect();
    $this->post($url, ['name' => 'Someone else', 'rating' => 1])->assertRedirect();
    expect(BrokerReview::count())->toBe(1);
    $this->get('/deal/'.$deal->id.'/review')->assertForbidden();

    $this->get(route('hosts.show', $this->host))->assertDontSee('Quick and honest.');
    BrokerReview::sole()->update(['status' => 'approved']);
    $this->get(route('hosts.show', $this->host))->assertSee('Quick and honest.')->assertSee('5.0 out of 5 from 1 buyers');
});

it('gives the top partner badge to hosts with five live islands, and not when it is switched off', function () {
    expect($this->host->isTopPartner())->toBeFalse();
    Island::factory()->count(4)->create(['host_id' => $this->host->id, 'status' => 'live', 'is_demo' => false]);
    expect($this->host->isTopPartner())->toBeTrue();
    panels(['top_partner_badge' => false]);
    expect($this->host->isTopPartner())->toBeFalse();
});

it('forecasts commission from open deals weighted by stage', function () {
    Deal::create(['island_id' => $this->island->id, 'host_id' => $this->host->id, 'buyer_name' => 'A', 'buyer_email' => 'a@example.test', 'stage' => 'offer', 'currency' => 'USD']);
    Deal::create(['island_id' => $this->island->id, 'host_id' => $this->host->id, 'buyer_name' => 'B', 'buyer_email' => 'b@example.test', 'stage' => 'lead', 'currency' => 'USD', 'sale_value' => 800000, 'commission_percent' => 4]);
    Deal::create(['island_id' => $this->island->id, 'host_id' => $this->host->id, 'buyer_name' => 'C', 'buyer_email' => 'c@example.test', 'stage' => 'closed', 'currency' => 'USD', 'sale_value' => 500000, 'commission_percent' => 5]);
    $summary = CommissionForecast::summary();
    // Offer: 1,000,000 x 5% x 0.4 = 20,000. Lead: 800,000 x 4% x 0.05 = 1,600.
    expect($summary['expected'])->toEqualWithDelta(21600, 0.01)->and($summary['possible'])->toEqualWithDelta(82000, 0.01)->and($summary['earned'])->toEqualWithDelta(25000, 0.01)->and($summary['deals'])->toBe(2);
});

it('sends brokers their numbers weekly when set to every week', function () {
    config(['mail.default' => 'array']);
    $this->host->update(['permission_status' => 'agreed', 'permission_at' => now()->subDays(10)]);
    $this->host->user()->associate(User::factory()->create(['email' => 'broker@example.test']))->save();
    $this->artisan('brokers:chase');
    expect(MailMessage::where('subject', 'Your listings this week')->count())->toBe(1);
    $this->travel(3)->days();
    $this->artisan('brokers:chase');
    expect(MailMessage::where('subject', 'Your listings this week')->count())->toBe(1);
    $this->travel(5)->days();
    $this->artisan('brokers:chase');
    expect(MailMessage::where('subject', 'Your listings this week')->count())->toBe(2);
});

it('gives the top partner badge to hosts with three approved reviews averaging 4.5, on the hosts list too', function () {
    foreach ([5, 5, 4] as $i => $rating) {
        BrokerReview::create(['host_id' => $this->host->id, 'name' => 'Buyer '.$i, 'rating' => $rating, 'status' => 'approved']);
    }
    BrokerReview::create(['host_id' => $this->host->id, 'name' => 'Hidden', 'rating' => 1, 'status' => 'rejected']);
    expect($this->host->fresh()->isTopPartner())->toBeTrue();
    $this->get('/hosts')->assertOk()->assertSee('Top partner');
});
