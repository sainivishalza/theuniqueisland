<?php

use App\Actions\Mail\BrokerMail;
use App\Actions\Outreach\FindLeads;
use App\Filament\Pages\ManageOutreach;
use App\Filament\Resources\OutreachLeads\Pages\ManageOutreachLeads;
use App\Filament\Resources\OutreachSuppressions\Pages\ManageOutreachSuppressions;
use App\Models\AgentDraft;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\OutreachLead;
use App\Models\OutreachSuppression;
use App\Models\Provider;
use App\Models\User;
use App\Settings\OutreachSettings;
use App\Support\Agent\Outreach;
use App\Support\Outreach\Robots;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array', 'agent.enabled' => true, 'agent.outreach_enabled' => true, 'agent.outreach_per_day' => 20]);
    $s = app(OutreachSettings::class);
    $s->search_api_key = 'serper-key-123';
    $s->broker_searches = ['private island for sale broker'];
    $s->lawyer_searches = ['property and immigration lawyer {country}'];
    $s->searches_per_run = 1;
    $s->save();
    $this->html = fn (string $title, string $body) => Http::response("<html><head><title>{$title}</title></head><body>{$body}</body></html>", 200, ['Content-Type' => 'text/html; charset=utf-8']);
    $this->lead = fn (array $attrs = []) => OutreachLead::create($attrs + ['kind' => 'broker', 'name' => 'Blue Cay Islands', 'domain' => 'bluecay.example', 'website' => 'https://www.bluecay.example/',
        'email' => 'info@bluecay.example', 'listings' => ['Moon Island, Belize', 'Coral Cay Island, Honduras'], 'score' => 2, 'status' => 'found']);
});

it('finds a new island broker and keeps only the business address on its own site', function () {
    Host::factory()->create(['website' => 'https://www.known.example/']);
    Http::fake([
        'google.serper.dev/*' => Http::response(['organic' => [
            ['link' => 'https://www.bluecay.example/islands', 'title' => 'Blue Cay'], ['link' => 'https://onepropertee.com/x', 'title' => 'x'],
            ['link' => 'https://www.facebook.com/islands', 'title' => 'fb'], ['link' => 'https://www.known.example/', 'title' => 'known'], ['link' => 'https://nobot.example/', 'title' => 'nobot'],
        ]]),
        'nobot.example/robots.txt' => Http::response("User-agent: *\nDisallow: /"),
        'www.bluecay.example/robots.txt' => Http::response('', 404),
        'www.bluecay.example/contact-us' => ($this->html)('Contact', '<p>Write to jane@bluecay.example or info@bluecay.example</p>'),
        'www.bluecay.example/' => ($this->html)('Blue Cay Islands | Home', '<h1>Private islands for sale</h1><h2>Moon Island, Belize</h2><h2>Coral Cay Island, Honduras</h2><a href="/contact-us">Contact us</a><a href="mailto:bluecayowner@gmail.com">mail</a>'),
    ]);

    $result = app(FindLeads::class)('broker');

    $lead = OutreachLead::sole();
    expect($result['found'])->toBe(1)->and($lead->domain)->toBe('bluecay.example')->and($lead->email)->toBe('info@bluecay.example')
        ->and($lead->email_page)->toBe('https://www.bluecay.example/contact-us')->and($lead->name)->toBe('Blue Cay Islands')->and($lead->listings)->toBe(['Moon Island, Belize', 'Coral Cay Island, Honduras']);
    Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'onepropertee') || str_contains($r->url(), 'facebook') || str_contains($r->url(), 'known.example') || $r->url() === 'https://nobot.example/');

    app(FindLeads::class)('broker');
    expect(OutreachLead::count())->toBe(1);
});

it('ranks law firms with both property transfer and immigration first and writes to them first', function () {
    Island::factory()->create(['country_code' => 'PH', 'status' => 'live']);
    Http::fake([
        'google.serper.dev/*' => Http::response(['organic' => [['link' => 'https://onelaw.example/', 'title' => 'One'], ['link' => 'https://alllaw.example/', 'title' => 'All']]]),
        '*/robots.txt' => Http::response('', 404),
        'onelaw.example/' => ($this->html)('One Law', '<p>Law firm for real estate and property in the Philippines. info@onelaw.example</p>'),
        'alllaw.example/' => ($this->html)('All Law', '<p>Law firm: property transfer, immigration and visas, company formation. Contact: contact@alllaw.example</p>'),
    ]);

    app(FindLeads::class)('lawyer');

    $all = OutreachLead::where('domain', 'alllaw.example')->sole();
    expect($all->country_code)->toBe('PH')->and($all->services)->toBe(['property', 'immigration', 'company'])->and($all->score)->toBeGreaterThan(OutreachLead::where('domain', 'onelaw.example')->sole()->score);

    config(['agent.outreach_per_day' => 1]);
    $this->artisan('outreach:send')->assertSuccessful();

    expect(MailMessage::where('direction', 'out')->pluck('email')->all())->toBe(['contact@alllaw.example'])
        ->and($all->fresh()->status)->toBe('contacted');
    $firm = Provider::sole();
    expect($firm->name)->toBe('All Law')->and($firm->invite_status)->toBe('sent')->and($firm->is_published)->toBeFalse()->and($firm->services)->toBe(['property', 'immigration', 'company']);
});

it('sends invitations by itself with a no-thanks link, or leaves them for approval when automatic sending is off', function () {
    ($this->lead)();
    $s = app(OutreachSettings::class);
    $s->auto_send = false;
    $s->save();

    $this->artisan('outreach:send')->assertSuccessful();
    expect(AgentDraft::where('source_type', 'lead_invite')->sole()->status)->toBe('draft')->and(MailMessage::count())->toBe(0);

    $s->auto_send = true;
    $s->save();
    $this->artisan('outreach:send')->assertSuccessful();

    $mail = MailMessage::where('direction', 'out')->sole();
    expect($mail->email)->toBe('info@bluecay.example')->and($mail->body)->toContain('Moon Island, Belize')->and($mail->body)->toContain('send the buyers who ask about them straight to you')
        ->and($mail->body)->toContain('/outreach/no-thanks/')->and(OutreachLead::sole()->status)->toBe('contacted')
        ->and(AgentDraft::where('source_type', 'lead_invite')->sole()->reviewed_by)->toBeNull();
});

it('keeps to the daily limit across hours', function () {
    config(['agent.outreach_per_day' => 2]);
    foreach (range(1, 4) as $i) {
        ($this->lead)(['domain' => "firm{$i}.example", 'email' => "info@firm{$i}.example", 'website' => "https://firm{$i}.example/"]);
    }
    foreach (range(1, 4) as $hour) {
        $this->artisan('outreach:send')->assertSuccessful();
    }

    expect(MailMessage::where('direction', 'out')->count())->toBe(2)->and(Outreach::sentToday())->toBe(2);
});

it('sends one follow-up after the set days, and none to a firm that replied', function () {
    $quiet = ($this->lead)(['status' => 'contacted', 'contacted_at' => now()->subDays(8)]);
    $answered = ($this->lead)(['domain' => 'answer.example', 'email' => 'info@answer.example', 'website' => 'https://answer.example/', 'status' => 'contacted', 'contacted_at' => now()->subDays(8)]);
    app(BrokerMail::class)->receive('<r1@answer.example>', 'info@answer.example', 'Ana', 'Re: Your islands', 'Yes, tell me more.', now());

    $this->artisan('outreach:send')->assertSuccessful();
    $this->artisan('outreach:send')->assertSuccessful();

    expect($answered->fresh()->status)->toBe('replied')
        ->and(MailMessage::where('direction', 'out')->pluck('email')->all())->toBe(['info@bluecay.example'])
        ->and($quiet->fresh()->followed_up_at)->not->toBeNull();
});

it('never writes again after a no thanks, a no-thanks reply or a bounce', function () {
    $lead = ($this->lead)();
    $url = URL::signedRoute('outreach.no-thanks', ['lead' => $lead->id]);

    $this->get($url)->assertOk()->assertSee('Stop emails from us');
    expect($lead->fresh()->status)->toBe('found');
    $this->post(route('outreach.no-thanks', ['lead' => $lead->id]))->assertForbidden();
    $this->post($url)->assertOk();
    expect($lead->fresh()->status)->toBe('declined')->and(OutreachSuppression::blocks('sales@bluecay.example'))->toBeTrue();

    $noReply = ($this->lead)(['domain' => 'nope.example', 'email' => 'info@nope.example', 'website' => 'https://nope.example/', 'status' => 'contacted', 'contacted_at' => now()]);
    app(BrokerMail::class)->receive('<r2@nope.example>', 'info@nope.example', null, 'Re: hello', 'Thanks, but we are not interested.', now());
    expect($noReply->fresh()->status)->toBe('declined')->and(OutreachSuppression::blocks('info@nope.example'))->toBeTrue();

    $bounced = ($this->lead)(['domain' => 'gone.example', 'email' => 'info@gone.example', 'website' => 'https://gone.example/', 'status' => 'contacted', 'contacted_at' => now()]);
    app(BrokerMail::class)->receive('<b1@mx>', 'mailer-daemon@mx.example', null, 'Undelivered', 'Delivery to info@gone.example failed.', now());
    expect($bounced->fresh()->status)->toBe('bounced')->and(OutreachSuppression::blocks('info@gone.example'))->toBeTrue();

    $draft = AgentDraft::create(['source_type' => 'invite', 'source_id' => 1, 'to_email' => 'info@nope.example', 'status' => 'draft', 'body' => 'x']);
    expect(Outreach::blocked($draft))->toContain('not written to again');
    $this->artisan('outreach:send')->assertSuccessful();
    expect(MailMessage::where('direction', 'out')->count())->toBe(0);
});

it('follows robots.txt rules for our agent and for everyone', function () {
    $robots = new Robots;
    expect($robots->parse("User-agent: *\nDisallow: /private\nAllow: /private/contact"))->toBe([[false, '/private'], [true, '/private/contact']])
        ->and($robots->parse("User-agent: Googlebot\nDisallow:\n\nUser-agent: TheUniqueIslandBot\nDisallow: /"))->toBe([[false, '/']]);

    Http::fake(['a.example/robots.txt' => Http::response("User-agent: *\nDisallow: /private\nAllow: /private/contact"), 'b.example/robots.txt' => Http::response('', 503)]);
    expect($robots->allowed('https://a.example/islands'))->toBeTrue()->and($robots->allowed('https://a.example/private/x'))->toBeFalse()
        ->and($robots->allowed('https://a.example/private/contact'))->toBeTrue()->and($robots->allowed('https://b.example/'))->toBeFalse();
});

it('shows the finder screens to admins only and keeps the search key hidden', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    ($this->lead)();
    $this->actingAs($admin);
    Livewire::test(ManageOutreachLeads::class)->assertOk()->assertSee('Blue Cay Islands');
    Livewire::test(ManageOutreachSuppressions::class)->assertOk();
    Livewire::test(ManageOutreach::class)->assertOk()->assertDontSee('serper-key-123')->assertSet('data.search_api_key', null)
        ->set('data.search_provider', 'brave')->call('save')->assertHasNoErrors();
    expect(app(OutreachSettings::class)->search_api_key)->toBe('serper-key-123');

    $host = User::factory()->create();
    $host->assignRole('host');
    $this->actingAs($host)->get('/admin/outreach-leads')->assertForbidden();
});

it('starts a search within minutes when the key is first saved or Find now is pressed', function () {
    $s = app(OutreachSettings::class);
    $s->search_api_key = null;
    $s->save();
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);
    Http::fake(['google.serper.dev/*' => Http::response(['organic' => []])]);

    $this->artisan('outreach:find --requested')->assertSuccessful();
    Http::assertNothingSent();

    Livewire::test(ManageOutreach::class)->set('data.search_api_key', 'new-key-456')->call('save')->assertHasNoErrors();
    $this->artisan('outreach:find --requested')->assertSuccessful();
    Http::assertSentCount(1);

    $this->artisan('outreach:find --requested')->assertSuccessful();
    Http::assertSentCount(1);
    Livewire::test(ManageOutreach::class)->callAction('findNow');
    $this->artisan('outreach:find --requested')->assertSuccessful();
    Http::assertSentCount(2);
});

it('spreads the daily limit evenly over all 24 hours', function () {
    config(['agent.outreach_per_day' => 40]);
    foreach (range(1, 5) as $i) {
        ($this->lead)(['domain' => "firm{$i}.example", 'email' => "info@firm{$i}.example", 'website' => "https://firm{$i}.example/"]);
    }
    $this->artisan('outreach:send')->assertSuccessful();
    expect(MailMessage::where('direction', 'out')->count())->toBe(2);

    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'outreach:send'));
    $this->travelTo(now()->setTime(3, 0));
    expect($event->expression)->toBe('0 * * * *')->and($event->filtersPass(app()))->toBeTrue();
});

it('keeps any site that sells islands and skips general estate agents', function () {
    expect(FindLeads::islandBroker(['Moon Island, Belize', 'Coral Cay Island'], true))->toBeTrue()
        ->and(FindLeads::islandBroker(['Moon Island, Belize', 'Lakeside villas', 'City flats'], true))->toBeTrue()
        ->and(FindLeads::islandBroker(['Long Island homes for sale', 'Staten Island condos', 'Rhode Island farms'], true))->toBeFalse()
        ->and(FindLeads::islandBroker(['Moon Island, Belize', 'Coral Cay Island'], false))->toBeFalse();

    Http::fake([
        'google.serper.dev/*' => Http::response(['organic' => [['link' => 'https://homes.example/', 'title' => 'Homes']]]),
        'homes.example/robots.txt' => Http::response('', 404),
        'homes.example/' => ($this->html)('Best Homes', '<h2>Long Island homes for sale</h2><h2>Staten Island condos</h2><p>info@homes.example. Island living at its best.</p>'),
    ]);
    app(FindLeads::class)('broker');
    expect(OutreachLead::sole()->status)->toBe('not_island')->and(OutreachLead::sole()->email)->toBeNull();

    ($this->lead)(['domain' => 'old.example', 'email' => 'info@old.example', 'website' => 'https://old.example/', 'listings' => ['Long Island homes']]);
    $this->artisan('outreach:send')->assertSuccessful();
    expect(OutreachLead::where('domain', 'old.example')->sole()->status)->toBe('not_island')->and(MailMessage::count())->toBe(0);
});

it('has room in the database for every kind of outreach draft', function () {
    // SQLite ignores column lengths and MySQL does not, so the length is checked here.
    $migration = file_get_contents(database_path('migrations/2027_02_17_100000_widen_agent_draft_source_type.php'));
    preg_match("/string\('source_type', (\d+)\)/", $migration, $found);

    foreach (Outreach::TYPES as $type) {
        expect(strlen($type))->toBeLessThanOrEqual((int) $found[1]);
    }
});
