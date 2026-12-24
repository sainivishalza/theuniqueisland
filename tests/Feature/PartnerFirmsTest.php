<?php

use App\Actions\Deals\InvitePartner;
use App\Actions\Deals\PostDealMessage;
use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Filament\Resources\CountryGuides\Pages\ManageCountryGuides;
use App\Models\Conversation;
use App\Models\CountryGuide;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Host;
use App\Models\Island;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use App\Notifications\PartnerMeetingRequested;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\DealRoom;
use App\Support\PartnerMatch;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Notification::fake();
    config(['agent.alert_email' => 'owner@example.test']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->buyer = User::factory()->create(['email' => 'ana@buyer.test']);
    $this->broker = User::factory()->create();
    $this->broker->assignRole('host');
    $host = Host::factory()->create(['user_id' => $this->broker->id, 'status' => 'approved']);
    $this->island = Island::factory()->create(['host_id' => $host->id, 'country_code' => 'PH', 'title' => ['en' => 'Coral Cay']]);
    $firm = fn (array $a) => Provider::create($a + ['kind' => 'lawyer', 'contact' => 'office@firm.test', 'is_published' => true, 'consented_on' => today()]);
    $this->local = $firm(['name' => 'Alba Law', 'country_code' => 'PH', 'services' => ['property'], 'email' => 'alba@firm.test']);
    $this->both = $firm(['name' => 'Zamora Partners', 'country_code' => 'SG', 'countries_served' => ['PH', 'SG'], 'services' => ['property', 'immigration', 'company'], 'email' => 'zamora@firm.test']);
    $firm(['name' => 'Fiji Legal', 'country_code' => 'FJ', 'services' => ['property', 'immigration']]);
    $firm(['name' => 'Hidden Law', 'country_code' => 'PH', 'services' => ['property', 'immigration'], 'is_published' => false]);
    app(InvitePartner::class)($this->both);
    $this->deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $host->id, 'buyer_name' => 'Ana Lopez', 'buyer_email' => 'ana@buyer.test']);
});

it('lists only approved firms for the island\'s country, those covering every need first', function () {
    expect(PartnerMatch::firms('PH', 'PH', 'person')->map(fn ($m) => $m['provider']->name)->all())->toBe(['Alba Law', 'Zamora Partners'])
        ->and(PartnerMatch::firms('PH', 'IN', 'person')->map(fn ($m) => $m['provider']->name)->all())->toBe(['Zamora Partners', 'Alba Law'])
        ->and(PartnerMatch::needs('PH', 'IN', 'company'))->toBe(['property', 'immigration', 'company'])
        ->and(PartnerMatch::firms('PH', 'IN', null)->first()['missing'])->toBe([])
        ->and(PartnerMatch::firms('PH', 'IN', null)->last()['missing'])->toBe(['immigration']);

    // A buyer from another country: the agent sees what each firm handles and the visa rule.
    $this->deal->update(['buyer_citizenship' => 'IN']);
    $prompt = app(AgentContext::class)->prompt('buyer', 'Ana', 'Lawyer', 'Who can do the transfer?', $this->island, null, $this->deal->fresh());
    expect($prompt)->toContain('Zamora Partners (handles: Property transfer, Immigration and visas, Company formation)')->toContain('Buyer shared: citizenship IN')
        ->not->toContain('Hidden Law')->not->toContain('Fiji Legal')->not->toContain('<guide>')
        ->and(AgentContext::system())->toContain('buying property usually does not give a visa or residency');
});

it('saves only what the buyer chooses to share, and only the buyer can', function () {
    $this->actingAs($this->buyer)->post(route('deals.intake', $this->deal), ['buyer_citizenship' => 'in', 'buying_as' => 'company', 'buyer_timeline' => ''])->assertRedirect();
    expect($this->deal->fresh())->buyer_citizenship->toBe('IN')->buying_as->toBe('company')->buyer_timeline->toBeNull();
    $this->actingAs($this->buyer)->post(route('deals.intake', $this->deal), ['buyer_timeline' => 'tomorrow'])->assertSessionHasErrors('buyer_timeline');
    $this->actingAs($this->broker)->post(route('deals.intake', $this->deal), ['buyer_citizenship' => 'US'])->assertForbidden();
    expect($this->deal->fresh()->buyer_citizenship)->toBe('IN');
});

it('lets the buyer book a meeting with an approved firm, which joins the private chat, and tells the owner', function () {
    $this->actingAs($this->buyer)->get(route('deals.show', $this->deal))->assertOk()
        ->assertSee('Consult with a lawyer')->assertSee('Zamora Partners')->assertDontSee('Alba Law'); // Alba has no partner login yet
    $this->actingAs($this->broker)->post(route('deals.meeting', $this->deal), ['provider_id' => $this->both->id])->assertSessionHasErrors('provider_id');
    $this->actingAs($this->buyer)->post(route('deals.meeting', $this->deal), ['provider_id' => $this->local->id])->assertSessionHasErrors('provider_id');
    expect($this->deal->fresh()->provider_id)->toBeNull();

    $this->actingAs($this->buyer)->post(route('deals.meeting', $this->deal), ['provider_id' => $this->both->id])->assertRedirect(route('deals.show', $this->deal));
    $deal = $this->deal->fresh();
    $partner = $this->both->fresh()->user;
    expect($deal->provider_id)->toBe($this->both->id)->and($deal->meeting_requested_at)->not->toBeNull()
        ->and(DealRoom::roleFor($partner, $deal))->toBe('partner')
        ->and(DealMessage::where('deal_id', $deal->id)->sole()->body)->toContain('gives no legal advice')
        ->and(Task::where('deal_id', $deal->id)->where('title', 'like', '%asked to meet Zamora Partners%')->exists())->toBeTrue()
        ->and(Conversation::where('channel', 'deal')->sole()->unread)->toBe(0);
    Notification::assertSentTo($partner, PartnerMeetingRequested::class);
    Notification::assertSentTo(new AnonymousNotifiable, PartnerMeetingRequested::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'owner@example.test' && $n->forOwner);

    app(InvitePartner::class)($this->local);
    $this->actingAs($this->buyer)->post(route('deals.meeting', $this->deal), ['provider_id' => $this->local->id])->assertSessionHasErrors('provider_id');
    expect($this->deal->fresh()->provider_id)->toBe($this->both->id);
});

it('shows a country guide to buyers and the agent only once a partner firm checked it and the owner approved it', function () {
    $guide = CountryGuide::create(['country_code' => 'PH', 'foreign_ownership' => 'Foreigners cannot own land directly.', 'company_route' => 'Many buyers use a local company with 60% Filipino ownership.', 'status' => 'draft']);
    $this->get(route('buying-guides.show', 'ph'))->assertNotFound();
    expect(app(AgentContext::class)->prompt('buyer', null, 'Q', 'Can I own it?', $this->island))->not->toContain('<guide>');

    Livewire::actingAs($this->admin)->test(ManageCountryGuides::class)->callTableAction('approve', $guide);
    expect($guide->fresh()->status)->toBe('draft'); // no firm has checked it yet
    $guide->update(['checked_by_provider_id' => $this->both->id, 'checked_on' => today()]);
    Livewire::actingAs($this->admin)->test(ManageCountryGuides::class)->callTableAction('approve', $guide);
    expect($guide->fresh()->status)->toBe('approved');

    $this->get(route('buying-guides.show', 'ph'))->assertOk()->assertSee('Foreigners cannot own land directly.')->assertSee('Checked by Zamora Partners')->assertSee('not legal advice');
    expect(app(AgentContext::class)->prompt('buyer', null, 'Q', 'Can I own it?', $this->island))->toContain('<guide>')->toContain('60% Filipino ownership')
        ->and(PartnerMatch::needs('PH', 'PH', 'person'))->toContain('company'); // the approved guide names a company route

    Livewire::actingAs($this->admin)->test(ManageCountryGuides::class)->callTableAction('edit', $guide, ['country_code' => 'PH', 'foreign_ownership' => 'Changed text.']);
    expect($guide->fresh()->status)->toBe('draft');
    $this->get(route('buying-guides.show', 'ph'))->assertNotFound();
});

it('shares documents in the deal chat with its members only, and our team sees them in the inbox', function () {
    Storage::fake('local');
    $this->deal->update(['provider_id' => $this->both->id]);
    $partner = $this->both->fresh()->user;
    $this->actingAs($this->buyer)->post(route('deals.messages.store', $this->deal), ['body' => '', 'file' => UploadedFile::fake()->create('proof of funds.pdf', 300, 'application/pdf')])->assertRedirect();
    $message = DealMessage::where('deal_id', $this->deal->id)->sole();
    expect($message->body)->toBe('Shared a file.')->and($message->attachment_name)->toBe('proof of funds.pdf');
    Storage::disk('local')->assertExists($message->attachment_path);

    $this->actingAs($partner)->get(route('deals.file', [$this->deal, $message]))->assertOk()->assertDownload('proof of funds.pdf');
    $this->actingAs($this->admin)->get(route('deals.file', [$this->deal, $message]))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('deals.file', [$this->deal, $message]))->assertForbidden();
    $this->actingAs($this->buyer)->post(route('deals.messages.store', $this->deal), ['body' => 'see', 'file' => UploadedFile::fake()->create('run.exe', 10)])->assertSessionHasErrors('file');
    expect(DealMessage::count())->toBe(1);

    $conversation = Conversation::where('channel', 'deal')->sole();
    expect($conversation->thread()[0]['file']['name'])->toBe('proof of funds.pdf');
});

it('summarises a deal chat for the owner only, without writing in the chat', function () {
    $seen = new ArrayObject;
    app()->instance(AgentBrain::class, new class($seen) implements AgentBrain
    {
        public function __construct(private ArrayObject $seen) {}

        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            $this->seen['prompt'] = $messages[0]['content'];

            return new AgentAnswer("1. Early talks.\n2. Wants the title papers.\n3. nothing yet\n4. nothing yet\n5. Send papers.", 'general', false, '', 'fake');
        }
    });
    app(PostDealMessage::class)($this->deal, $this->buyer, 'Please send the title papers to ana@buyer.test');
    $conversation = Conversation::where('channel', 'deal')->sole();
    Livewire::actingAs($this->admin)->test(ManageConversations::class)->callTableAction('summary', $conversation)->assertNotified();
    expect($seen['prompt'])->toContain('[email]')->not->toContain('ana@buyer.test')->and(DealMessage::count())->toBe(1);
});
