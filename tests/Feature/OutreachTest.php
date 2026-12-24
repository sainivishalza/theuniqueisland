<?php

use App\Actions\Agent\SendDraft;
use App\Filament\Resources\AgentDrafts\Pages\ManageAgentDrafts;
use App\Filament\Resources\Providers\Pages\ManageProviders;
use App\Filament\Widgets\ListingGoalWidget;
use App\Models\AgentDraft;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\Provider;
use App\Models\ScrapeQueue;
use App\Models\User;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\Agent\AgentUnavailable;
use App\Support\Agent\OutreachNotAllowed;
use App\Support\LeadImporter;
use App\Support\ListingGoal;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Stands in for the AI when writing invitations. */
class FakeOutreachBrain implements AgentBrain
{
    /** @var array<int, string> */
    public array $prompts = [];

    public function __construct(public ?AgentAnswer $next = null) {}

    public function configured(): bool
    {
        return true;
    }

    public function answer(string $system, array $messages): AgentAnswer
    {
        $this->prompts[] = $messages[0]['content'];

        return $this->next ?? throw new AgentUnavailable('none');
    }
}

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array', 'agent.enabled' => true]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->brain = new FakeOutreachBrain(new AgentAnswer('I saw Coral Key on your site and think our buyers would like it.', 'general', false, '', 'fake: m'));
    app()->instance(AgentBrain::class, $this->brain);
    $this->broker = fn (string $email = 'jane@islandco.test', array $attributes = []) => Host::factory()->create(['user_id' => User::factory()->create(['name' => 'Jane Broker', 'email' => $email])->id, 'is_broker' => true, 'display_name' => 'Island Co', 'website' => 'https://www.islandco.test'] + $attributes);
});

it('drafts one personal invitation per new broker, with their private yes or no-thanks link, and sends nothing', function () {
    $host = ($this->broker)();
    ScrapeQueue::create(['source' => 'www.islandco.test', 'source_url' => 'https://www.islandco.test/coral-key', 'facts' => ['title' => 'Coral Key', 'country' => 'Philippines'], 'status' => 'new']);

    $this->artisan('agent:outreach')->assertSuccessful();
    $this->artisan('agent:outreach')->assertSuccessful();

    $draft = AgentDraft::sole();
    expect($draft->source_type)->toBe('invite')->and($draft->status)->toBe('draft')->and($draft->to_email)->toBe('jane@islandco.test')
        ->and($draft->body)->toStartWith('Hello Jane,')->toContain('I saw Coral Key')->toContain('/broker/'.$host->id)->toContain('we will not write to you again')
        ->and($this->brain->prompts[0])->toContain('Coral Key')->not->toContain('jane@islandco.test')
        ->and(MailMessage::count())->toBe(0)->and($host->fresh()->permission_status)->toBe('not_contacted');

    config(['agent.enabled' => false]);
    ($this->broker)('other@islandco.test');
    $this->artisan('agent:outreach');
    expect(AgentDraft::count())->toBe(1);
});

it('uses a plain text when no AI is set up or when the AI text breaks a rule', function () {
    $this->brain->next = new AgentAnswer('We only charge 5% commission, guaranteed buyers within a week!', 'general', false);
    ($this->broker)();
    $this->artisan('agent:outreach');

    expect(AgentDraft::sole()->body)->toContain('Listing is free')->not->toContain('commission')->and(AgentDraft::sole()->model)->toBeNull();
});

it('sends at most the daily number of invitations, and never to someone who said no', function () {
    config(['agent.outreach_per_day' => 1]);
    $first = ($this->broker)('one@islandco.test');
    $second = ($this->broker)('two@islandco.test');
    $refused = ($this->broker)('three@islandco.test');
    $this->artisan('agent:outreach');
    [$a, $b, $c] = AgentDraft::orderBy('id')->get()->all();

    app(SendDraft::class)($a, $this->admin, $a->subject, $a->body);
    expect($first->fresh()->permission_status)->toBe('sent')->and(MailMessage::count())->toBe(1);

    Livewire::actingAs($this->admin)->test(ManageAgentDrafts::class)->callTableAction('send', $b, ['subject' => $b->subject, 'body' => $b->body])->assertNotified('Not sent');
    expect($b->fresh()->status)->toBe('draft')->and(MailMessage::count())->toBe(1);

    $this->travel(1)->days();
    $refused->update(['permission_status' => 'refused']);
    expect(fn () => app(SendDraft::class)($c, $this->admin, $c->subject, $c->body))->toThrow(OutreachNotAllowed::class);
    app(SendDraft::class)($b, $this->admin, $b->subject, $b->body);
    expect($second->fresh()->permission_status)->toBe('sent')->and(MailMessage::count())->toBe(2);
});

it('invites lawyers to the directory only with an opt-out that is honoured, and suggests only published ones', function () {
    $lawyer = Provider::create(['kind' => 'lawyer', 'name' => 'Reyes Law', 'country_code' => 'PH', 'contact' => 'reyeslaw.test', 'email' => 'Info@ReyesLaw.test', 'jurisdiction' => 'Philippines']);
    Provider::create(['kind' => 'lawyer', 'name' => 'Cruz Partners', 'country_code' => 'PH', 'contact' => 'cruz.test', 'consented_on' => now(), 'is_published' => true]);

    $this->artisan('agent:outreach');
    $draft = AgentDraft::sole();
    expect($draft->source_type)->toBe('lawyer')->and($draft->to_email)->toBe('info@reyeslaw.test')->and($draft->body)->toContain('/directory/no-thanks/'.$lawyer->id);

    $link = str($draft->body)->match('#https?://\S+/directory/no-thanks/\S+#')->toString();
    $this->get($link)->assertOk()->assertSee('We will not write to you again');
    expect($lawyer->fresh()->invite_status)->toBe('declined')
        ->and(fn () => app(SendDraft::class)($draft, $this->admin, $draft->subject, $draft->body))->toThrow(OutreachNotAllowed::class);
    $this->get('/directory/no-thanks/'.$lawyer->id)->assertForbidden();

    expect(AgentContext::lawyers('PH'))->toContain('Cruz Partners')->not->toContain('Reyes Law')->and(AgentContext::lawyers('FJ'))->toBe('');

    Livewire::actingAs($this->admin)->test(ManageProviders::class)
        ->callAction('create', ['kind' => 'lawyer', 'name' => 'New Firm', 'country_code' => 'PH', 'contact' => 'new.test', 'invite_status' => 'none', 'is_published' => true])
        ->assertHasActionErrors(['consented_on' => 'required']);
});

it('skips leads for islands we already list or already found on another site', function () {
    Island::factory()->create(['title' => ['en' => 'Coral Key'], 'country_code' => 'PH']);
    $path = tempnam(sys_get_temp_dir(), 'leads').'.csv';
    file_put_contents($path, "source,source_url,title,country\n"
        ."theluxeguide.com,https://www.theluxeguide.com/island/coral,Coral Key Island,Philippines\n"
        ."island-seeker.com,https://island-seeker.com/listing/blue-cay,Blue Cay,Fiji\n"
        ."islandsproperties.com,https://islandsproperties.com/blue,Blue Cay,FJ\n");

    $report = app(LeadImporter::class)->run($path);
    unlink($path);

    expect($report['summary'])->toMatchArray(['created' => 1, 'duplicate' => 2])
        ->and(collect($report['rows'])->pluck('message')->implode(' '))->toContain('Already listed on our site')->toContain('Already a lead from another site');
});

it('shows progress towards 1,000 listings, by region and by stage', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH']);
    Island::factory()->create(['status' => 'live', 'country_code' => 'FJ']);
    Island::factory()->create(['status' => 'live', 'country_code' => 'GR']);
    Island::factory()->create(['status' => 'draft', 'country_code' => 'GR']);
    ($this->broker)('sent@islandco.test', ['permission_status' => 'sent']);

    expect(ListingGoal::live())->toBe(3)->and(ListingGoal::byRegion())->toBe(['Asia and the Pacific' => 2, 'Europe' => 1])
        ->and(ListingGoal::pipeline())->toMatchArray(['Contacted' => 1, 'Listing started' => 1, 'Listed' => 3])
        ->and(ListingGoal::line())->toContain('Goal: 3 of 1,000 live listings');

    Livewire::actingAs($this->admin)->test(ListingGoalWidget::class)->assertSee('3 of 1,000')->assertSee('Asia and the Pacific: 2');
    $this->artisan('summary:weekly')->assertSuccessful();
});
