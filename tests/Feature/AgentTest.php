<?php

use App\Actions\Agent\DraftReply;
use App\Actions\Agent\DropStaleDrafts;
use App\Actions\Inbox\ReplyInConversation;
use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\AgentDrafts\Pages\ManageAgentDrafts;
use App\Filament\Resources\AiProviders\Pages\ManageAiProviders;
use App\Models\AgentChat;
use App\Models\AgentDraft;
use App\Models\AiProvider;
use App\Models\ChannelMessage;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DealNeedsYou;
use App\Settings\SiteSettings;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\Agent\AgentUnavailable;
use App\Support\Agent\Guardrails;
use App\Support\Agent\OpenAiCompatibleBrain;
use App\Support\Agent\ProviderPresets;
use App\Support\Agent\ShortMessage;
use App\Support\ChannelNotConnected;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Stands in for the AI: gives a set answer and remembers what it was sent. */
class FakeAgentBrain implements AgentBrain
{
    /** @var array<int, string> */
    public array $prompts = [];

    public function __construct(public ?AgentAnswer $next = null, public bool $ready = true) {}

    public function configured(): bool
    {
        return $this->ready;
    }

    public function answer(string $system, array $messages): AgentAnswer
    {
        $this->prompts[] = $messages[0]['content'];

        return $this->next ?? throw new AgentUnavailable('none');
    }
}

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    config(['agent.enabled' => true, 'agent.alert_email' => 'owner@example.test']);
    $this->brain = new FakeAgentBrain(new AgentAnswer("Hello Ana, yes, the listing says it has fresh water.\n\nThe Unique Island team", 'buyer_question', false, '', 'fake: test-model'));
    app()->instance(AgentBrain::class, $this->brain);
    Notification::fake();
    $this->receive = fn (string $body, string $from = 'buyer@example.test', string $subject = 'Question', string $id = '<m1@x>') => app(BrokerMail::class)->receive($id, $from, 'Ana Buyer', $subject, $body, now());
});

it('drafts a reply to a buyer email once, and sends nothing until a person does', function () {
    ($this->receive)('Does the island have fresh water?');

    $this->artisan('agent:run')->assertSuccessful();
    $this->artisan('agent:run')->assertSuccessful();

    $draft = AgentDraft::sole();
    expect($draft->status)->toBe('draft')->and($draft->to_email)->toBe('buyer@example.test')->and($draft->subject)->toBe('Re: Question')
        ->and($draft->body)->toContain('fresh water')->and($draft->model)->toBe('fake: test-model')
        ->and($this->brain->prompts)->toHaveCount(1)
        ->and(MailMessage::where('direction', 'out')->count())->toBe(0);
    Notification::assertNothingSent();
});

it('never sends email addresses or phone numbers to the AI service', function () {
    ($this->receive)('Call me on +44 7700 900123 or write to ana@private.test about the island.');

    $this->artisan('agent:run');

    expect($this->brain->prompts[0])->not->toContain('ana@private.test')->not->toContain('7700 900123')->not->toContain('buyer@example.test')
        ->toContain('[email]')->toContain('[phone]');
});

it('hands an offer to the owner without asking the AI: deal paused, a task for today and an alert email', function () {
    $island = Island::factory()->create();
    $deal = Deal::create(['island_id' => $island->id, 'buyer_name' => 'Ana', 'buyer_email' => 'Buyer@example.test', 'stage' => 'lead']);
    ($this->receive)('We would like to make an offer of USD 2m.');

    $this->artisan('agent:run');

    $draft = AgentDraft::sole();
    expect($draft->status)->toBe('handed_off')->and($draft->handoff_reason)->toContain('offer')->and($draft->deal_id)->toBe($deal->id)
        ->and($this->brain->prompts)->toBe([])->and($deal->fresh()->agent_paused_at)->not->toBeNull()
        ->and(Task::sole()->deal_id)->toBe($deal->id);
    Notification::assertSentOnDemand(DealNeedsYou::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'owner@example.test');

    // From now on the owner has this deal: the agent writes nothing more on it.
    ($this->receive)('Any news?', id: '<m2@x>');
    $this->artisan('agent:run');
    expect(AgentDraft::latest('id')->first()->status)->toBe('discarded')->and($this->brain->prompts)->toBe([]);
});

it('hands over a deal that has reached the offer stage, whatever the message says', function () {
    Deal::create(['buyer_name' => 'Ana', 'buyer_email' => 'buyer@example.test', 'stage' => 'offer']);
    ($this->receive)('Hello again');

    $this->artisan('agent:run');

    expect(AgentDraft::sole()->status)->toBe('handed_off')->and(AgentDraft::sole()->handoff_reason)->toContain('Offer');
});

it('hands over when the AI says so, and when its reply breaks a rule', function () {
    $this->brain->next = new AgentAnswer('', 'general', true, 'Asks about a visa.');
    ($this->receive)('Can I live there?');
    $this->artisan('agent:run');
    expect(AgentDraft::sole()->status)->toBe('handed_off')->and(AgentDraft::sole()->handoff_reason)->toBe('Asks about a visa.');

    $this->brain->next = new AgentAnswer('Good news: we can give you a discount. Send us the money via bank details below.', 'buyer_question', false);
    ($this->receive)('Is it still for sale?', 'other@example.test', id: '<m2@x>');
    $this->artisan('agent:run');
    $second = AgentDraft::where('to_email', 'other@example.test')->sole();
    expect($second->status)->toBe('handed_off')->and($second->handoff_reason)->toContain('broke a rule')->and($second->body)->toContain('discount');
    Notification::assertSentOnDemandTimes(DealNeedsYou::class, 2);
});

it('leaves junk, the site\'s own notices, bounces, reports and held enquiries alone, and does nothing while off', function () {
    ($this->receive)('Delivery failed', 'mailer-daemon@example.test');
    ($this->receive)('Weekly check', (string) config('mail.from.address'), id: '<m2@x>');
    ($this->receive)('Win money', 'spam@example.test', id: '<m3@x>')->update(['is_spam' => true]);
    Enquiry::factory()->create(['type' => 'report', 'message' => 'Fake listing']);
    Enquiry::factory()->create(['status' => 'flagged', 'message' => 'Held one']);

    $this->artisan('agent:run');
    expect(AgentDraft::count())->toBe(0);

    ($this->receive)('A real question', id: '<m4@x>');
    config(['agent.enabled' => false]);
    $this->artisan('agent:run');
    config(['agent.enabled' => true]);
    $this->brain->ready = false;
    $this->artisan('agent:run');
    expect(AgentDraft::count())->toBe(0);
});

it('answers an enquiry from the listing\'s own facts and marks it contacted once a person sends the reply', function () {
    $island = Island::factory()->create(['title' => ['en' => 'Coral Cay'], 'sale_price' => 2500000, 'sale_currency' => 'USD', 'listing_type' => 'sale']);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'email' => 'ana@example.test', 'message' => 'Is there a jetty?']);

    $this->artisan('agent:run');
    expect($this->brain->prompts[0])->toContain('Coral Cay')->toContain('Asking price: USD 2,500,000');

    $draft = AgentDraft::sole();
    Livewire::actingAs($this->admin)->test(ManageAgentDrafts::class)->assertCanSeeTableRecords([$draft])
        ->callTableAction('send', $draft, ['subject' => 'Re: Coral Cay', 'body' => 'Edited by our team'])->assertHasNoTableActionErrors();

    expect($draft->fresh()->status)->toBe('sent')->and($draft->fresh()->reviewed_by)->toBe($this->admin->id)
        ->and(MailMessage::where('direction', 'out')->sole()->body)->toBe('Edited by our team')
        ->and(MailMessage::where('direction', 'out')->sole()->email)->toBe('ana@example.test')
        ->and($enquiry->fresh()->status)->toBe('contacted');
});

it('answers "how much?" and a stated budget with the listed price instead of handing them over', function () {
    $island = Island::factory()->create(['title' => ['en' => 'Coral Cay'], 'sale_price' => 2500000, 'sale_currency' => 'USD', 'listing_type' => 'sale']);
    $this->brain->next = new AgentAnswer("Hello, the asking price of Coral Cay is USD 2,500,000.\n\nThe Unique Island team", 'buyer_question', false, '', 'fake: test-model');
    Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'email' => 'ana@example.test', 'message' => 'Hello, how much?']);
    Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'email' => 'ben@example.test', 'message' => 'Our budget is USD 3m. Is this one within it?']);

    $this->artisan('agent:run');

    expect(AgentDraft::where('to_email', 'ana@example.test')->sole()->status)->toBe('draft')
        ->and(AgentDraft::where('to_email', 'ben@example.test')->sole()->status)->toBe('draft')
        ->and(AgentDraft::where('to_email', 'ana@example.test')->sole()->body)->toContain('USD 2,500,000')
        ->and(Task::count())->toBe(0)
        ->and(app(Guardrails::class)->handOffReason('We would like to make an offer of USD 2m', null))->not->toBeNull();
});

it('lets a person drop a draft and turn the agent back on for a paused deal', function () {
    $deal = Deal::create(['buyer_name' => 'Ana', 'buyer_email' => 'ana@example.test', 'agent_paused_at' => now()]);
    $draft = AgentDraft::create(['source_type' => 'mail', 'source_id' => 1, 'deal_id' => $deal->id, 'to_email' => 'ana@example.test', 'subject' => 'Re: Hi', 'body' => 'Text', 'status' => 'handed_off', 'handoff_reason' => 'An offer.']);

    Livewire::actingAs($this->admin)->test(ManageAgentDrafts::class)->callTableAction('drop', $draft)->callTableAction('resume', $draft);

    expect($draft->fresh()->status)->toBe('discarded')->and($deal->fresh()->agent_paused_at)->toBeNull();
});

it('checks the AI\'s replies with fixed rules', function () {
    $guard = new Guardrails;
    config(['app.url' => 'https://theuniqueisland.com']);

    expect($guard->problems('The asking price is USD 2,500,000. See https://theuniqueisland.com/island/coral-cay', [2500000.0]))->toBe([])
        ->and($guard->problems('It could go for USD 2,000,000.', [2500000.0]))->not->toBe([])
        ->and($guard->problems('Have a look at https://other-site.test/deal'))->toContain('it links to another site')
        ->and($guard->problems('Write to broker@agency.test'))->toContain('it contains an email address')
        ->and($guard->problems('We guarantee a clean title.'))->toContain('it makes a promise or talks terms')
        ->and($guard->handOffReason('What does the island offer for families?', null))->toBeNull()
        ->and($guard->handOffReason('Can we arrange a site visit next month?', null))->toContain('visit')
        ->and(Guardrails::number('$1.5m'))->toBe(1500000.0);
});

it('runs the site chat: answers facts, hands offers to the owner, then takes an email address', function () {
    $this->post('/agent/chat', ['message' => 'Hi'])->assertNotFound();
    $this->get('/')->assertDontSee('Ask us about an island');

    config(['agent.chat_enabled' => true]);
    // hx-boost="false": without it htmx reloads the page on Send and the box vanishes before the answer shows.
    $this->get('/')->assertSee('Ask us about an island')->assertSee('hx-boost="false" @submit.prevent="send()"', false);

    $first = $this->postJson('/agent/chat', ['message' => 'Is there fresh water?'])->assertOk()->assertJson(['state' => 'answer'])->json();
    expect($first['reply'])->toContain('fresh water');

    $this->postJson('/agent/chat', ['message' => 'I want to make an offer', 'token' => $first['token']])->assertJson(['state' => 'handed_off']);
    $draft = AgentDraft::where('source_type', 'chat')->sole();
    expect($draft->status)->toBe('handed_off')->and($draft->incoming)->toContain('make an offer');
    Notification::assertSentOnDemand(DealNeedsYou::class);

    $this->postJson('/agent/chat', ['message' => 'It is ana@example.test', 'token' => $first['token']])->assertJson(['state' => 'thanks']);
    expect($draft->fresh()->to_email)->toBe('ana@example.test')->and(AgentChat::sole()->email)->toBe('ana@example.test');
});

it('tells the chat about the live listings of the country a visitor names', function () {
    config(['agent.chat_enabled' => true]);
    $shown = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 1250000, 'sale_currency' => 'USD', 'title' => ['en' => 'Shown Cay']]);
    Island::factory()->create(['status' => 'draft', 'country_code' => 'PH', 'title' => ['en' => 'Draft Cay']]);
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'is_demo' => true, 'title' => ['en' => 'Demo Cay']]);

    $first = $this->postJson('/agent/chat', ['message' => 'Which islands do you sell in the Philippines?'])->assertOk()->json();
    expect(end($this->brain->prompts))->toContain('Shown Cay', 'USD 1,250,000', '/island/'.$shown->slug, '/buy?country=PH')->not->toContain('Draft Cay', 'Demo Cay');

    // A follow-up without the country keeps talking about it.
    $this->postJson('/agent/chat', ['message' => 'Which one is biggest?', 'token' => $first['token']])->assertOk();
    expect(end($this->brain->prompts))->toContain('Shown Cay');

    $this->postJson('/agent/chat', ['message' => 'What do you have?'])->assertOk();
    expect(end($this->brain->prompts))->toContain('Live listings per country: Philippines: 1');
});

it('keeps AI keys encrypted, masked in the admin and unchanged when the field is left empty', function () {
    $page = Livewire::actingAs($this->admin)->test(ManageAiProviders::class)
        ->callAction('create', ['name' => 'OpenRouter', 'base_url' => 'https://ai.example.test/v1', 'model' => 'openrouter/free', 'api_key' => 'sk-secret-key-1234', 'is_active' => true])
        ->assertHasNoActionErrors();

    $provider = AiProvider::where('name', 'OpenRouter')->sole();
    expect(DB::table('ai_providers')->where('id', $provider->id)->value('api_key'))->not->toContain('sk-secret')->and($provider->api_key)->toBe('sk-secret-key-1234')
        ->and($provider->toArray())->not->toHaveKey('api_key');
    $page->assertSee('…1234')->assertDontSee('sk-secret-key-1234');

    Livewire::actingAs($this->admin)->test(ManageAiProviders::class)
        ->callTableAction('edit', $provider, ['name' => 'OpenRouter free', 'base_url' => 'https://ai.example.test/v1', 'model' => 'openrouter/free', 'api_key' => ''])->assertHasNoTableActionErrors();
    expect($provider->fresh()->api_key)->toBe('sk-secret-key-1234')->and($provider->fresh()->name)->toBe('OpenRouter free');

    $host = User::factory()->create();
    $host->assignRole('host');
    $this->actingAs($host)->get('/admin/ai-providers')->assertForbidden();
    $this->actingAs($host)->get('/admin/agent-drafts')->assertForbidden();
});

it('tries the next provider when one is over its limit, and records which one answered', function () {
    $json = '{"reply": "Hello from the second", "intent": "general", "handoff": false, "handoff_reason": ""}';
    Http::fake([
        'https://first.example.test/*' => Http::response(['error' => 'rate limited'], 429),
        'https://second.example.test/*' => Http::response(['model' => 'free-model', 'choices' => [['message' => ['content' => "Sure:\n```json\n{$json}\n```"]]], 'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 9]]),
    ]);
    $first = AiProvider::create(['name' => 'First', 'base_url' => 'https://first.example.test/v1', 'model' => 'a', 'api_key' => 'key-one', 'sort' => 1]);
    AiProvider::create(['name' => 'Off', 'base_url' => 'https://off.example.test/v1', 'model' => 'b', 'api_key' => 'key-off', 'sort' => 0, 'is_active' => false]);
    $second = AiProvider::create(['name' => 'Second', 'base_url' => 'https://second.example.test/v1/', 'model' => 'c', 'api_key' => 'key-two', 'sort' => 2]);

    $answer = (new OpenAiCompatibleBrain)->answer('Rules', [['role' => 'user', 'content' => 'Hi']]);

    expect($answer->reply)->toBe('Hello from the second')->and($answer->model)->toBe('Second: free-model')->and($answer->inputTokens)->toBe(50)
        ->and($first->fresh()->last_error)->toBe('over its limit (HTTP 429)')->and($second->fresh()->last_ok_at)->not->toBeNull();
    Http::assertSent(fn ($request) => $request->url() === 'https://second.example.test/v1/chat/completions' && $request->hasHeader('Authorization', 'Bearer key-two') && $request['model'] === 'c');
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'off.example.test'));

    Livewire::actingAs($this->admin)->test(ManageAiProviders::class)->callTableAction('test', $second);
    expect((new OpenAiCompatibleBrain)->test($first))->toBe('over its limit (HTTP 429)');
});

function chatFrom(string $body, string $key = 'dm:9'): ChannelMessage
{
    $conversation = Conversation::record('facebook', $key, 'Ana', $body, now(), true);

    return ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'in', 'body' => $body, 'sent_at' => now()]);
}

it('writes no draft for a message with no words, only one task', function () {
    app(DraftReply::class)->forChannelMessage(chatFrom('Reel: https://www.instagram.com/reel/abc/'));
    app(DraftReply::class)->forChannelMessage(chatFrom('[attachment or removed message: open Facebook to see it]'));

    expect(AgentDraft::where('status', 'discarded')->count())->toBe(2)->and($this->brain->prompts)->toBeEmpty()
        ->and(Task::sole()->note)->toBe('Sent a reel, open it.');
    Notification::assertNothingSent();
});

it('answers a bare hello with the three questions, without the AI, and waits for approval', function () {
    $draft = app(DraftReply::class)->forChannelMessage(chatFrom('Hello!'));
    app(DraftReply::class)->forChannelMessage(chatFrom('hi'));

    expect($draft->status)->toBe('draft')->and($draft->body)->toContain('budget')->and($this->brain->prompts)->toBeEmpty()
        ->and(AgentDraft::where('status', 'draft')->count())->toBe(1)
        ->and(ShortMessage::greeting('Hello, is the island still for sale?'))->toBeFalse()
        ->and(ShortMessage::textless('Is this it? https://example.test'))->toBeFalse();
});

it('drops a draft after you answer yourself, or after a week, but not before', function () {
    $answered = app(DraftReply::class)->forChannelMessage(chatFrom('Hello', 'dm:1'));
    $old = app(DraftReply::class)->forChannelMessage(chatFrom('Hello', 'dm:2'));
    $fresh = app(DraftReply::class)->forChannelMessage(chatFrom('Hello', 'dm:3'));
    $old->forceFill(['created_at' => now()->subDays(8)])->save();
    ChannelMessage::create(['conversation_id' => $answered->conversation_id, 'direction' => 'out', 'body' => 'Hi Ana', 'sent_at' => now()->addMinute()]);

    expect(app(DropStaleDrafts::class)())->toBe(2)
        ->and($answered->fresh()->handoff_reason)->toContain('already answered')
        ->and($old->fresh()->handoff_reason)->toContain('7 days')
        ->and($fresh->fresh()->status)->toBe('draft');
});

it('saves the country, budget and buy or rent a buyer mentions', function () {
    chatFrom('I want to buy an island in the Philippines');
    $conversation = chatFrom('My budget is USD 500k')->conversation;

    expect($conversation->fresh()->buyerSummary())->toBe('Philippines · to buy · budget USD 500k');

    chatFrom('Call me on +63 917 123 4567');
    expect($conversation->fresh()->buyer_budget)->toBe('USD 500k');
});

it('tells the owner in the weekly summary how many drafts were sent unchanged, edited or dropped', function () {
    app(SiteSettings::class)->fill(['contact_email' => 'owner@example.test'])->save();
    foreach ([['sent', 'a', 'a', $this->admin->id], ['sent', 'b', 'a', $this->admin->id], ['discarded', 'a', 'a', $this->admin->id], ['discarded', 'a', 'a', null]] as $i => [$status, $body, $original, $by]) {
        AgentDraft::create(['source_type' => 'mail', 'source_id' => $i + 1, 'status' => $status, 'body' => $body, 'original_body' => $original, 'reviewed_by' => $by, 'reviewed_at' => now()]);
    }
    $text = '';
    Mail::shouldReceive('raw')->once()->andReturnUsing(function (string $body) use (&$text) {
        $text = $body;
    });

    $this->artisan('summary:weekly')->assertSuccessful();

    expect($text)->toContain('AI drafts: sent unchanged: 1 | sent after your edit: 1 | dropped by you: 1 | dropped on their own: 1');
});

it('marks their task done once you reply from the Inbox, and keeps it open if the reply fails', function () {
    $conversation = Conversation::record('site', 'chat:'.AgentChat::create(['token' => Str::uuid(), 'messages' => []])->id, 'Ana', 'Hello', now(), true);
    $other = Conversation::record('whatsapp', '639170000000', 'Ben', 'Hello', now(), true);
    $mine = Task::create(['title' => 'Reply to Ana', 'conversation_id' => $conversation->id, 'due_on' => today()]);
    $theirs = Task::create(['title' => 'Reply to Ben', 'conversation_id' => $other->id, 'due_on' => today()]);

    app(ReplyInConversation::class)($conversation, $this->admin, 'Hello Ana');
    expect(fn () => app(ReplyInConversation::class)($other, $this->admin, 'Hello Ben'))->toThrow(ChannelNotConnected::class);

    expect($mine->fresh()->done_at)->not->toBeNull()->and($theirs->fresh()->done_at)->toBeNull();
});

it('has Groq and Gemini rows ready that are skipped until a key is saved', function () {
    Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => '{"reply": "ok"}']]]])]);
    $rows = AiProvider::orderBy('sort')->get();
    expect($rows->pluck('name')->all())->toBe(['Groq', 'Google AI Studio (Gemini)'])->and((new OpenAiCompatibleBrain)->configured())->toBeFalse();
    Livewire::actingAs($this->admin)->test(ManageAiProviders::class)->assertSee('Add your key')->assertTableActionHidden('test', $rows[0]);

    Livewire::actingAs($this->admin)->test(ManageAiProviders::class)
        ->callTableAction('edit', $rows[1], ['name' => $rows[1]->name, 'base_url' => $rows[1]->base_url, 'model' => $rows[1]->model, 'api_key' => 'gem-key-9876'])
        ->assertHasNoTableActionErrors();
    expect((new OpenAiCompatibleBrain)->answer('Rules', [['role' => 'user', 'content' => 'Hi']])->reply)->toBe('ok');
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions' && $request->hasHeader('Authorization', 'Bearer gem-key-9876'));
});

it('lets the chat answer questions itself and keeps the judgement hand-over for written replies', function () {
    config(['agent.handoff_on_judgement' => true]);
    expect(AgentContext::system(chat: true))->not->toContain('Needs a person:')->toContain('Interest in buying alone is not a reason', 'asks to speak, meet or call someone')
        ->and(AgentContext::system())->toContain('Needs a person:')->not->toContain('chat box on our website');
});

it('lets the chat box get a fresh token when the page has been open too long', function () {
    expect(view('agent.chat')->render())->toContain('r.status === 419', 'r = await ask();');
});

it('fills the name, address and model from the chosen company, and still takes typed ones', function () {
    $page = Livewire::actingAs($this->admin)->test(ManageAiProviders::class)->mountAction('create')
        ->fillForm(['service' => 'cerebras'])
        ->assertSchemaStateSet(['name' => 'Cerebras', 'base_url' => 'https://api.cerebras.ai/v1', 'model' => 'gpt-oss-120b'])
        ->fillForm(['model' => 'my-own-model', 'api_key' => 'csk-1'])->callMountedAction()->assertHasNoActionErrors();
    expect(AiProvider::where('name', 'Cerebras')->sole()->model)->toBe('my-own-model');

    $page->callAction('create', ['service' => 'other', 'name' => 'Mine', 'base_url' => 'https://ai.mine.test/v1', 'model' => 'm', 'api_key' => 'k'])->assertHasNoActionErrors();
    expect(AiProvider::where('name', 'Mine')->sole()->base_url)->toBe('https://ai.mine.test/v1')
        ->and(ProviderPresets::keyFor('https://api.groq.com/openai/v1'))->toBe('groq')->and(ProviderPresets::keyFor('https://ai.mine.test/v1'))->toBe('other');
});
