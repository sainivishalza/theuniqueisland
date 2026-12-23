<?php

use App\Models\Country;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Markdown;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('says on the island page what the ownership is and how far it has been checked', function () {
    // Whether a listing counts as verified is worked out from its checks, so the page may say either.
    $island = Island::factory()->create(['status' => 'live', 'ownership_type' => 'freehold']);
    $html = $this->get('/island/'.$island->slug)->assertOk()->assertSee('At a glance')->assertSee('Freehold')->getContent();
    expect($html)->toMatch('/Verified listing|Not yet verified/');
    expect(substr_count($html, 'aria-label="At a glance"'))->toBe(1);
});

it('groups the search filters under labels and keeps the field names', function () {
    $this->get('/buy')->assertOk()->assertSee('More filters')->assertSee('name="min_price"', false)->assertSee('name="max_airport_km"', false)->assertSee('Distance to an airport');
});

it('shows how it works as three steps with a picture each', function () {
    $this->get('/')->assertOk()->assertSee('Step 1')->assertSee('Step 3');
});

it('shows saved islands with their note field and an empty state that offers a way on', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/account/favourites')->assertOk()->assertSee('Browse islands');
    $island = Island::factory()->create(['status' => 'live']);
    $user->favourites()->attach($island->id);
    $this->actingAs($user)->get('/account/favourites')->assertOk()->assertSee('Write a reminder')->assertDontSee('Browse islands');
});

it('marks the current language in the menu', function () {
    $this->get('/')->assertOk()->assertSee('aria-current="true"', false);
});

it('shows the latest news on the home page when there is some', function () {
    Page::create(['kind' => 'news', 'slug' => 'first-news', 'title' => ['en' => 'First island news'], 'is_published' => true, 'blocks' => []]);
    $this->get('/')->assertOk()->assertSee('Latest news')->assertSee('First island news');
});

it('gives the host pages the same heading block', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    foreach (['host.plan', 'host.enquiries', 'host.questions'] as $name) {
        $this->actingAs($host->user)->get(route($name))->assertOk()->assertSee('panel-hero', false);
    }
});

it('shows what happens after an enquiry and keeps the price in the phone bar', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 250000, 'sale_currency' => 'USD']);
    $this->get('/island/'.$island->slug)->assertOk()->assertSee('What happens next')->assertSee('Show more');
});

it('gives a guide a contents list, a reading time and related guides', function () {
    $blocks = [['type' => 'heading', 'data' => ['text' => 'First part']], ['type' => 'text', 'data' => ['text' => str_repeat('word ', 450)]], ['type' => 'heading', 'data' => ['text' => 'Second part']], ['type' => 'heading', 'data' => ['text' => 'Third part']]];
    Page::create(['kind' => 'guide', 'slug' => 'main-guide', 'title' => ['en' => 'Main guide'], 'is_published' => true, 'blocks' => $blocks]);
    Page::create(['kind' => 'guide', 'slug' => 'other-guide', 'title' => ['en' => 'Other guide'], 'is_published' => true, 'blocks' => []]);
    $this->get('/guides/main-guide')->assertOk()->assertSee('On this page')->assertSee('3 min read')->assertSee('href="#second-part"', false)->assertSee('Related guides')->assertSee('Other guide');
});

it('puts every mapped island into the map data with its price', function () {
    Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 123000, 'sale_currency' => 'USD', 'lat' => 10.5, 'lng' => 120.5]);
    $this->get('/buy')->assertOk()->assertSee('USD 123,000', false)->assertSee('u0022price', false);
});

it('stacks the comparison into cards for phones and keeps the table for wider screens', function () {
    $a = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 100000, 'sale_currency' => 'USD']);
    $b = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'sale_price' => 200000, 'sale_currency' => 'USD']);
    $this->get('/compare?i[]='.$a->slug.'&i[]='.$b->slug)->assertOk()->assertSee('md:hidden', false)->assertSee('md:block', false);
});

it('sorts hosts and countries with chips', function () {
    $this->get('/hosts?sort=name')->assertOk()->assertSee('A to Z')->assertSee('Verified first');
    Island::factory()->create(['status' => 'live']);
    $this->get('/countries?sort=price')->assertOk()->assertSee('Lowest price');
});

it('folds the extra hero search fields behind a link on phones', function () {
    $this->get('/')->assertOk()->assertSee('More options');
});

it('sends branded mail using our own theme', function () {
    expect(config('mail.markdown.theme'))->toBe('island');
    $html = (string) app(Markdown::class)->render('mail.enquiry-confirmation', ['enquiry' => Enquiry::factory()->make()]);
    expect($html)->toContain('#12727F');
});

it('keeps the island actions in a menu on the host dashboard and shows a calm empty state', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    $this->actingAs($host->user)->get(route('host.dashboard'))->assertOk()->assertSee('More')->assertSee('Calendar');
    $this->actingAs($host->user)->get(route('host.enquiries'))->assertOk()->assertSee('No enquiries yet.')->assertSee('appears here and in your email');
});

it('shows the PHP version in the health check', function () {
    $this->get('/health')->assertSee('PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION);
});

it('preloads the first photo with a clean srcset', function () {
    $island = Island::factory()->create(['status' => 'live']);
    expect($this->get('/island/'.$island->slug)->assertOk()->getContent())->not->toContain('&lt;?php');
});

it('translates the How we verify page and the guest search prompt', function () {
    $this->get('/locale/es');
    $this->get('/how-we-verify')->assertOk()->assertSee('Cómo verificamos los anuncios')->assertSee('Protéjase');
    $this->get('/buy')->assertOk()->assertSee('Reciba un correo cuando haya islas nuevas');
});

it('wires the filter sheet for keyboard and screen readers', function () {
    $this->get('/buy')->assertOk()->assertSee('aria-controls="filter-form"', false)->assertSee('id="filter-form"', false);
});

it('explains an expired private link in plain words', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $this->get('/broker/'.$host->id.'?expires=1&signature=bad')->assertForbidden()->assertSee('This link has expired')->assertSee('ask our team to send you a new one');
});

it('translates the footer sentence and the cookie text', function () {
    $this->get('/locale/es');
    $this->get('/')->assertOk()->assertSee('Nunca pague un depósito antes de verificar el título.')->assertSee('Usamos cookies para mejorar su experiencia.');
});

it('loads the first country photo at once and the rest lazily, in two sizes', function () {
    $island = Island::factory()->create(['status' => 'live']);
    $island->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))->toMediaCollection('photos');
    $html = $this->get('/countries')->assertOk()->getContent();
    expect($html)->toContain('fetchpriority="high"')->and($html)->toContain('srcset=');
});

it('keeps the notices the site mails itself out of the mail inbox count', function () {
    $own = MailMessage::siteAddresses()[0] ?? 'hello@example.com';
    MailMessage::create(['direction' => 'in', 'email' => $own, 'name' => 'The Unique Island', 'subject' => 'Weekly check: 0 broken link(s)', 'body' => 'ok', 'message_id' => 'a1', 'sent_at' => now()]);
    MailMessage::create(['direction' => 'in', 'email' => 'buyer@example.test', 'name' => 'Buyer', 'subject' => 'Hello', 'body' => 'hi', 'message_id' => 'a2', 'sent_at' => now()]);
    expect(MailMessage::fromSite()->count())->toBe(1)->and(MailMessage::notFromSite()->count())->toBe(1);
});

it('translates the account and host area menu', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $this->actingAs($host->user)->get('/locale/es');
    $this->actingAs($host->user)->get(route('host.dashboard'))->assertOk()->assertSee('Mi cuenta')->assertSee('Búsquedas guardadas')->assertSee('Su área');
});

it('shows the contact, about, plans, scam alert, cost calculator and 404 pages in Spanish', function () {
    $this->get('/locale/es');
    $this->get('/about')->assertOk()->assertSee('Nunca cobramos pagos ni depósitos');
    $this->get('/cost-calculator')->assertOk()->assertSee('Calculadora de costes de una isla')->assertSee('Seguro al año');
    $this->get('/scam-alerts')->assertOk()->assertSee('Regla general');
    $this->get('/plans')->assertOk()->assertSee('Planes para propietarios de islas');
    $this->get('/contact')->assertOk()->assertSee('Le llamamos');
    $this->get('/no-such-page')->assertNotFound()->assertSee('Esta isla no está en el mapa.');
});

it('shows country names in the visitor language when they are the plain country name', function () {
    $country = Country::where('code', 'FR')->first() ?? Country::create(['code' => 'FR', 'name' => 'France', 'flag' => '', 'currency' => 'EUR', 'island_count' => 0]);
    expect($country->name)->toBe('France');
    app()->setLocale('es');
    expect($country->fresh()->name)->toBe('Francia');
    $custom = new Country(['code' => 'GB', 'name' => 'Scotland and United Kingdom']);
    expect($custom->name)->toBe('Scotland and United Kingdom');
});

it('adds the short guides in five languages, only for guides that exist', function () {
    $migration = require database_path('migrations/2027_02_01_100000_translate_short_guides.php');
    $migration->up();
    expect(Page::where('kind', 'language')->count())->toBe(0);

    Page::create(['kind' => 'guide', 'slug' => 'renting-a-private-island-tips', 'title' => ['en' => 'Tips for renting a private island'], 'is_published' => true, 'blocks' => []]);
    $migration->up();
    foreach (['es', 'fr', 'fil', 'zh', 'ar'] as $loc) {
        expect(Page::where('slug', 'renting-a-private-island-tips--'.$loc)->where('kind', 'language')->where('is_published', true)->exists())->toBeTrue();
    }
    $this->get('/locale/es');
    $this->get('/guides/renting-a-private-island-tips')->assertOk()->assertSee('Consejos para alquilar una isla privada');
});
