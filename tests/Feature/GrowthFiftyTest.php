<?php

use App\Jobs\PushNewIsland;
use App\Models\Deal;
use App\Models\EmailPreference;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\IslandPackage;
use App\Models\Page;
use App\Models\PushSubscription;
use App\Models\SurveyAnswer;
use App\Models\User;
use App\Models\WhatsappSubscriber;
use App\Notifications\BuyerNote;
use App\Settings\IntegrationSettings;
use App\Settings\PanelSettings;
use App\Support\BrowserPush;
use App\Support\FlightTimes;
use App\Support\PhotoFingerprint;
use App\Support\SmartSearch;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->host = Host::factory()->create(['status' => 'approved', 'display_name' => 'Reef Brokers']);
    $this->island = Island::factory()->create(['host_id' => $this->host->id, 'status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Coral Key'], 'slug' => 'coral-key',
        'listing_type' => 'sale', 'sale_price' => 1500000, 'sale_currency' => 'USD', 'area_ha' => 4, 'lat' => 10.5, 'lng' => 119.4]);
});

function fiftyPanels(array $values): void
{
    $panels = app(PanelSettings::class);
    foreach ($values as $key => $value) {
        $panels->{$key} = $value;
    }
    $panels->save();
}

it('turns a plain sentence into search filters and sends the visitor to the results', function () {
    $f = SmartSearch::parse('island for sale under 2 million in the Philippines with a dock and solar, at least 3 hectares');
    expect($f)->toMatchArray(['listing' => 'sale', 'max_price' => 2000000, 'country' => 'PH', 'min_ha' => 3.0])->and($f['amenities'])->toContain('dock', 'solar');
    expect(SmartSearch::parse('somewhere quiet'))->toBe(['q' => 'somewhere quiet']);
    expect(SmartSearch::parse('a villa for 10 people'))->toMatchArray(['listing' => 'rent', 'guests' => 10]);

    $this->get('/search/ask?ask='.urlencode('buy under 2 million in the Philippines'))->assertRedirect()->assertRedirectContains('max_price=2000000');
});

it('gives the same photo the same fingerprint, a different photo a far one, and finds islands by photo', function () {
    $draw = function (bool $flip): string {
        $img = imagecreatetruecolor(64, 64);
        imagefill($img, 0, 0, imagecolorallocate($img, 20, 80, 160));
        imagefilledrectangle($img, $flip ? 32 : 0, 0, $flip ? 63 : 31, 63, imagecolorallocate($img, 240, 220, 150));
        $path = tempnam(sys_get_temp_dir(), 'pf').'.png';
        imagepng($img, $path);

        return $path;
    };
    $a = PhotoFingerprint::ofFile($draw(false));
    $b = PhotoFingerprint::ofFile($draw(true));
    expect($a)->toMatch('/^[0-9a-f]{16}$/')->and(PhotoFingerprint::distance($a, $a))->toBe(0)->and(PhotoFingerprint::distance($a, $b))->toBeGreaterThan(20);

    $this->get('/search/photo')->assertOk()->assertSee('Search by photo');
});

it('estimates flight times from big cities and shows hospital, supply port and flight times on the island page', function () {
    $times = FlightTimes::from(10.5, 119.4);
    expect($times)->toHaveCount(8)->and(collect($times)->min())->toBeGreaterThan(0);

    $this->island->update(['nearest_hospital' => 'Puerto Princesa Hospital', 'hospital_km' => 40, 'supply_port' => 'El Nido', 'supply_port_km' => 12]);
    $this->get('/island/coral-key')->assertOk()->assertSee('Puerto Princesa Hospital')->assertSee('El Nido')->assertSee('Flying time, roughly');
});

it('serves the market report, the new-listing feeds, packages, events, residency and how-to-list pages', function () {
    IslandPackage::create(['slug' => 'palawan-pair', 'title' => 'Palawan pair', 'is_published' => true, 'island_ids' => [$this->island->id]]);

    $this->get('/market/report')->assertOk()->assertSee('Private island market report');
    $this->get('/market/report.pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get('/feed.xml')->assertOk()->assertSee('Coral Key');
    $this->get('/feed.json')->assertOk()->assertJsonFragment(['title' => 'Coral Key']);
    $this->get('/packages')->assertOk()->assertSee('Palawan pair');
    $this->get('/packages/palawan-pair')->assertOk()->assertSee('Coral Key');
    $this->get('/island-events')->assertOk();
    $this->get('/residency-by-investment')->assertOk()->assertSee('not legal or immigration advice', false);
    $this->get('/how-to-list')->assertOk()->assertSee('List your private island for free', false);
});

it('emails the buyer when the deal moves on only when switched on and allowed, and honours their email choices', function () {
    Notification::fake();
    $enquiry = Enquiry::factory()->create(['island_id' => $this->island->id]);
    $deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $this->host->id, 'enquiry_id' => $enquiry->id, 'buyer_name' => 'Ana', 'buyer_email' => 'ana@buyer.test']);

    $deal->update(['stage' => 'viewing']);
    Notification::assertNothingSent();

    fiftyPanels(['deal_stage_emails' => true]);
    $deal->update(['stage' => 'offer']);
    Notification::assertSentOnDemandTimes(BuyerNote::class, 1);

    $this->post(URL::signedRoute('email.preferences.save', ['email' => 'ana@buyer.test']), ['island_alerts' => '1'])->assertRedirect();
    expect(EmailPreference::allows('ana@buyer.test', 'deal_updates'))->toBeFalse()->and(EmailPreference::allows('ana@buyer.test', 'island_alerts'))->toBeTrue();
    $deal->update(['stage' => 'contract']);
    Notification::assertSentOnDemandTimes(BuyerNote::class, 1);

    $this->get('/email-preferences?email=ana@buyer.test')->assertForbidden();
});

it('takes one answer to the why-not question from a signed link, and only one', function () {
    $enquiry = Enquiry::factory()->create(['island_id' => $this->island->id]);
    $deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $this->host->id, 'enquiry_id' => $enquiry->id, 'buyer_name' => 'Ana', 'buyer_email' => 'ana@buyer.test', 'stage' => 'lost']);
    $url = URL::signedRoute('survey.save', ['deal' => $deal->id]);

    $this->post($url, ['reason' => 'price', 'note' => 'Too dear for me'])->assertRedirect();
    $this->post($url, ['reason' => 'timing'])->assertRedirect();
    expect(SurveyAnswer::where('deal_id', $deal->id)->count())->toBe(1)->and(SurveyAnswer::first()->reason)->toBe('price');
    $this->post($url, ['reason' => 'nonsense'])->assertSessionHasErrors('reason');
});

it('offers WhatsApp island alerts only when switched on, and saves the number with its consent', function () {
    $this->get('/whatsapp-alerts')->assertNotFound();
    $settings = app(IntegrationSettings::class);
    $settings->whatsapp_broadcast = true;
    $settings->save();

    $this->get('/whatsapp-alerts')->assertOk()->assertSee('New islands on WhatsApp');
    $this->post('/whatsapp-alerts', ['phone' => '+63 917 123 4567', 'consent' => '1'])->assertRedirect();
    $sub = WhatsappSubscriber::first();
    expect($sub?->phone)->toBe('639171234567')->and($sub->unsubscribed_at)->toBeNull();
});

it('shows the people-looking line, the voice note and the away line only when switched on', function () {
    fiftyPanels(['viewers_now' => false, 'voice_notes' => false, 'chat_away' => false]);
    $this->get('/island/coral-key')->assertOk()->assertDontSee('islands.viewers', false)->assertDontSee('Voice note (optional)');

    fiftyPanels(['viewers_now' => true, 'voice_notes' => true]);
    $this->get('/island/coral-key')->assertOk()->assertSee('Voice note (optional)');
    $this->getJson('/island/coral-key/viewers')->assertOk()->assertJsonStructure(['count']);
});

it('records where an enquiry came from', function () {
    $this->get('/?utm_source=newsletter&utm_medium=email&utm_campaign=dec');
    $this->post(route('enquiries.store', 'coral-key'), ['type' => 'buy', 'name' => 'Ana', 'email' => 'ana@buyer.test', 'message' => 'Is the island still for sale, and can I visit in March?', 'consent' => '1']);
    $enquiry = Enquiry::latest('id')->first();
    expect($enquiry?->utm_source)->toBe('newsletter')->and($enquiry->utm_campaign)->toBe('dec');
});

it('splits the commission with a second broker', function () {
    $second = Host::factory()->create(['status' => 'approved']);
    $deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $this->host->id, 'buyer_name' => 'Ana', 'buyer_email' => 'ana@buyer.test', 'co_host_id' => $second->id, 'co_host_share' => 40, 'sale_value' => 1000000, 'commission_percent' => 5]);
    expect($deal->fresh()->commissionSplit())->toBe(['second' => 20000.0, 'rest' => 30000.0]);
});

it('gives a "Brings partners" badge to a broker who brought an approved broker, while invites are on', function () {
    $user = User::factory()->create();
    $this->host->update(['user_id' => $user->id]);
    Host::factory()->create(['status' => 'approved', 'referred_by' => $user->id]);
    fiftyPanels(['broker_invites' => true]);
    expect($this->host->fresh()->bringsPartners())->toBeTrue();
    fiftyPanels(['broker_invites' => false]);
    expect($this->host->fresh()->bringsPartners())->toBeFalse();
});

it('writes no blog draft without the switch and an AI connection, and never publishes one', function () {
    fiftyPanels(['ai_blog_drafts' => false]);
    $this->artisan('blog:draft')->assertSuccessful();
    expect(Page::where('kind', 'news')->count())->toBe(0);
});

it('opens the new admin screens for an admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->actingAs($admin);
    foreach (['/admin/survey-answers', '/admin/whatsapp-subscribers', '/admin/island-packages', '/admin/valuation-requests', '/admin/slow-requests', '/admin/duplicate-photos', '/admin/deals-board', '/admin/site-checks', '/admin/buyer-demand', '/admin/manage-panels', '/admin/manage-integrations'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('takes browser sign-ups for new-island notices only once the keys are made and it is switched on', function () {
    $sub = ['endpoint' => 'https://push.example.test/abc123', 'keys' => ['p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM', 'auth' => 'tBHItJI5svbpez7KI4CCXg']];
    $this->postJson('/push/subscribe', $sub)->assertNotFound();
    $this->get('/')->assertDontSee('Tell me about new islands in this browser');

    $keys = BrowserPush::makeKeys();
    $settings = app(IntegrationSettings::class);
    $settings->push_alerts = true;
    $settings->push_public_key = $keys['publicKey'];
    $settings->push_private_key = $keys['privateKey'];
    $settings->save();

    $this->get('/')->assertSee('Tell me about new islands in this browser');
    $this->postJson('/push/subscribe', $sub)->assertNoContent();
    $this->postJson('/push/subscribe', $sub)->assertNoContent();
    expect(PushSubscription::count())->toBe(1);
    $this->postJson('/push/subscribe', ['endpoint' => 'http://not-secure.test/x', 'keys' => ['p256dh' => 'a', 'auth' => 'b']])->assertUnprocessable();

    $this->postJson('/push/unsubscribe', ['endpoint' => $sub['endpoint']])->assertNoContent();
    expect(PushSubscription::count())->toBe(0);
});

it('sends one browser notice when an island goes live, and only when switched on', function () {
    $push = Mockery::mock(BrowserPush::class);
    $push->shouldReceive('ready')->andReturn(true);
    $push->shouldReceive('announce')->once()->andReturn(1);
    app()->instance(BrowserPush::class, $push);

    $draft = Island::factory()->create(['host_id' => $this->host->id, 'status' => 'pending', 'country_code' => 'PH']);
    $draft->update(['status' => 'live']);

    $settings = app(IntegrationSettings::class);
    $settings->push_alerts = true;
    $settings->save();
    $second = Island::factory()->create(['host_id' => $this->host->id, 'status' => 'pending', 'country_code' => 'PH']);
    $second->update(['status' => 'live']);
    (new PushNewIsland($second->id))->handle($push);
});
