<?php

use App\Actions\Mail\BrokerMail;
use App\Models\AgentDraft;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\NewsletterCampaign;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ViewingRequested;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\ListingCheck;
use App\Support\PriceInsight;
use App\Support\ReplyTime;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Notification::fake();
    config(['agent.enabled' => true, 'agent.alert_email' => 'owner@example.test']);
    $this->answers = new ArrayObject(['next' => new AgentAnswer("Hello Ana, happy to help.\n\nThe Unique Island team", 'buyer_question', false, '', 'fake'), 'systems' => []]);
    app()->instance(AgentBrain::class, new class($this->answers) implements AgentBrain
    {
        public function __construct(private ArrayObject $answers) {}

        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            $this->answers['systems'] = [...$this->answers['systems'], $system];

            return $this->answers['next'];
        }
    });
    $this->receive = fn (string $body, string $from = 'ana@buyer.test', string $id = '<m1@x>') => app(BrokerMail::class)->receive($id, $from, 'Ana Lopez', 'Question', $body, now());
    $this->buyer = User::factory()->create(['email' => 'ana@buyer.test']);
    $this->island = Island::factory()->create(['status' => 'live', 'is_private' => false, 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 1000000, 'sale_currency' => 'USD', 'island_type' => 'ocean']);
    $this->enquiry = Enquiry::factory()->create(['island_id' => $this->island->id, 'email' => 'ana@buyer.test', 'name' => 'Ana Lopez', 'follow_up_consent' => true, 'status' => 'contacted']);
    $this->deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $this->island->host_id, 'enquiry_id' => $this->enquiry->id, 'buyer_name' => 'Ana Lopez', 'buyer_email' => 'ana@buyer.test']);
});

it('holds spam and scam mail without a draft, and logs it, unless the owner switches the screen off', function () {
    ($this->receive)('We offer SEO services and guest post backlinks for your website.', 'seo@agency.test');
    $this->artisan('agent:run')->assertSuccessful();
    expect(AgentDraft::count())->toBe(0)->and(MailMessage::where('email', 'seo@agency.test')->sole()->is_spam)->toBeTrue();

    config(['agent.spam_filter' => false]);
    ($this->receive)('We offer SEO services and guest post backlinks.', 'other@agency.test', '<m2@x>');
    $this->artisan('agent:run')->assertSuccessful();
    expect(AgentDraft::where('to_email', 'other@agency.test')->count())->toBe(1)
        ->and(Activity::where('log_name', 'agent')->where('event', 'drafted')->count())->toBe(1); // every agent step is in Admin, Activity
});

it('follows the owner\'s edits in later drafts, when that helper is on', function () {
    AgentDraft::create(['source_type' => 'mail', 'source_id' => 1, 'to_email' => 'x@y.test', 'subject' => 'Re: hi', 'status' => 'sent', 'reviewed_at' => now(),
        'original_body' => 'Dear Sir or Madam, kindly note the island is listed.', 'body' => "Hi Sam, yes it is still listed. Call me on +63 917 555 1234.\n\nVishal"]);
    expect(AgentContext::ownerExamples())->toContain('Hi Sam, yes it is still listed')->toContain('[phone]')->not->toContain('917 555');

    ($this->receive)('Is it still for sale?');
    $this->artisan('agent:run')->assertSuccessful();
    $systems = $this->answers['systems'];
    expect(end($systems))->toContain('<example>');

    config(['agent.learn_from_edits' => false]);
    expect(AgentContext::ownerExamples())->toBe('');
});

it('moves a deal forward when the buyer asks for a viewing or makes an offer, never back', function () {
    $this->answers['next'] = new AgentAnswer('Thank you, our team will arrange it.', 'viewing_request', false, '', 'fake');
    ($this->receive)('Could we see the island next month?');
    $this->artisan('agent:run')->assertSuccessful();
    expect($this->deal->fresh()->stage)->toBe('viewing');

    $this->answers['next'] = new AgentAnswer('', 'offer', true, 'The buyer is making an offer.', 'fake');
    ($this->receive)('We would like to make an offer for the island.', 'ana@buyer.test', '<m2@x>'); // an offer always goes to the owner
    $this->artisan('agent:run')->assertSuccessful();
    expect($this->deal->fresh()->stage)->toBe('offer');

    $this->deal->update(['stage' => 'contract', 'agent_paused_at' => null]);
    expect($this->deal->fresh()->moveForwardTo('viewing', 'test'))->toBeFalse()->and($this->deal->fresh()->stage)->toBe('contract');
});

it('lets the buyer ask for a viewing that the owner confirms, and nobody else can', function () {
    $this->actingAs($this->buyer)->post(route('deals.viewing', $this->deal), ['dates' => [now()->subDay()->toDateString()], 'mode' => 'visit'])->assertSessionHasErrors('dates.0');
    $broker = User::factory()->create();
    $this->actingAs($broker)->post(route('deals.viewing', $this->deal), ['dates' => [now()->addWeek()->toDateString()], 'mode' => 'visit'])->assertSessionHasErrors('dates');

    $this->actingAs($this->buyer)->post(route('deals.viewing', $this->deal), ['dates' => [now()->addWeek()->toDateString(), now()->addWeeks(2)->toDateString(), ''], 'mode' => 'video', 'note' => 'Afternoons please'])
        ->assertRedirect(route('deals.show', $this->deal));
    $deal = $this->deal->fresh();
    expect($deal->stage)->toBe('viewing')->and($deal->viewing_mode)->toBe('video')->and($deal->viewing_options)->toHaveCount(2)
        ->and(DealMessage::where('deal_id', $deal->id)->sole()->body)->toContain('Nothing is booked yet')->toContain('Afternoons please')
        ->and(Task::where('deal_id', $deal->id)->where('title', 'like', 'Confirm a viewing%')->exists())->toBeTrue();
    Notification::assertSentTo(new AnonymousNotifiable, ViewingRequested::class);

    config(['agent.viewing_booking' => false]);
    $this->actingAs($this->buyer)->post(route('deals.viewing', $this->deal), ['dates' => [now()->addWeek()->toDateString()], 'mode' => 'visit'])->assertSessionHasErrors('dates');
});

it('gives the partner firm and our team a deal pack, and nobody else', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->deal->update(['buyer_citizenship' => 'IN', 'buying_as' => 'company']);
    $this->actingAs($admin)->get(route('deals.pack', $this->deal))->assertOk()->assertSee('Citizenship: IN')->assertSee('Through a company')->assertSee('none of it is legal advice');
    $this->actingAs($this->buyer)->get(route('deals.pack', $this->deal))->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('deals.pack', $this->deal))->assertForbidden();
});

it('drafts one note about a new island that fits, only for buyers who agreed to follow-ups', function () {
    $fits = Island::factory()->create(['status' => 'live', 'is_private' => false, 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 1200000, 'sale_currency' => 'USD', 'published_at' => now(), 'title' => ['en' => 'Pearl Isle']]);
    Island::factory()->create(['status' => 'live', 'is_private' => false, 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 5000000, 'sale_currency' => 'USD', 'published_at' => now()]);
    $noConsent = Enquiry::factory()->create(['island_id' => $this->island->id, 'email' => 'bo@buyer.test', 'follow_up_consent' => false]);
    Deal::create(['island_id' => $this->island->id, 'enquiry_id' => $noConsent->id, 'buyer_name' => 'Bo', 'buyer_email' => 'bo@buyer.test']);

    $this->artisan('agent:match-buyers')->assertSuccessful();
    $this->artisan('agent:match-buyers')->assertSuccessful();
    $draft = AgentDraft::where('source_type', 'match')->sole();
    expect($draft->to_email)->toBe('ana@buyer.test')->and($draft->source_id)->toBe($fits->id)->and($draft->status)->toBe('draft')
        ->and($draft->body)->toContain('Pearl Isle')->toContain(route('islands.show', $fits->slug))->toContain('tell us and we will stop');
});

it('drafts one follow-up for a buyer who went quiet, and none once they answer', function () {
    MailMessage::create(['direction' => 'out', 'email' => 'ana@buyer.test', 'subject' => 'Re: Question', 'body' => 'Details attached.', 'sent_at' => now()->subDays(8)]);
    $this->artisan('agent:quiet-buyers')->assertSuccessful();
    $this->artisan('agent:quiet-buyers')->assertSuccessful();
    expect(AgentDraft::where('source_type', 'quiet')->sole()->body)->toContain('There is no rush at all');

    AgentDraft::where('source_type', 'quiet')->delete();
    MailMessage::create(['direction' => 'in', 'email' => 'ana@buyer.test', 'subject' => 'Re', 'body' => 'Thanks!', 'sent_at' => now()->subDays(2)]);
    $this->artisan('agent:quiet-buyers')->assertSuccessful();
    expect(AgentDraft::where('source_type', 'quiet')->count())->toBe(0);
});

it('checks listings, compares prices, times our replies, sends the morning summary and drafts the newsletter', function () {
    $bare = Island::factory()->create(['nearest_airport' => null, 'description' => ['en' => 'Short.']]);
    expect(ListingCheck::problems($bare))->toContain('Missing: nearest airport')->toContain('Missing: a description of at least 300 characters')
        ->and(collect(ListingCheck::problems($bare))->contains(fn ($p) => str_starts_with($p, 'Only 0 photo')))->toBeTrue();

    foreach ([100, 200, 300] as $ha) {
        Island::factory()->create(['status' => 'live', 'country_code' => 'FJ', 'listing_type' => 'sale', 'sale_currency' => 'USD', 'sale_price' => $ha * 10000, 'area_ha' => $ha]);
    }
    $fj = Island::factory()->create(['status' => 'draft', 'country_code' => 'FJ', 'listing_type' => 'sale', 'sale_currency' => 'USD', 'sale_price' => 2000000, 'area_ha' => 100]);
    expect(PriceInsight::for($fj))->toContain('median USD 10,000 per hectare')->toContain('100% above');

    MailMessage::create(['direction' => 'in', 'email' => 'q@buyer.test', 'subject' => 'Q', 'body' => 'Hi', 'sent_at' => now()->subHours(5)]);
    MailMessage::create(['direction' => 'out', 'email' => 'q@buyer.test', 'subject' => 'Re', 'body' => 'Hello', 'sent_at' => now()->subHours(2)]);
    expect(ReplyTime::recent()['hours'])->toBe(3.0);

    $this->artisan('summary:daily')->expectsOutput('Sent.')->assertSuccessful();
    config(['agent.daily_summary' => false]);
    $this->artisan('summary:daily')->doesntExpectOutput('Sent.')->assertSuccessful();

    $this->travelTo(now()->startOfMonth()->addDays(10));
    Island::factory()->create(['status' => 'live', 'is_private' => false, 'published_at' => now(), 'title' => ['en' => 'June Isle']]);
    $this->travelTo(now()->addMonthNoOverflow()->startOfMonth()->addHours(7));
    $this->artisan('newsletter:draft-monthly')->assertSuccessful();
    $this->artisan('newsletter:draft-monthly')->assertSuccessful();
    $campaign = NewsletterCampaign::sole();
    expect($campaign->sent_at)->toBeNull()->and($campaign->body)->toContain('June Isle');
});
