<?php

use App\Actions\Chat\AccountChatMessage;
use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Filament\Resources\IslandQuestions\Pages\ListIslandQuestions;
use App\Models\AgentChat;
use App\Models\Conversation;
use App\Models\Island;
use App\Models\IslandQuestion;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DealNeedsYou;
use App\Notifications\TeamAnsweredChat;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Notification::fake();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->customer = User::factory()->create(['name' => 'Ana Lopez', 'email' => 'ana@buyer.test']);
    config(['agent.enabled' => true, 'agent.alert_email' => 'owner@example.test']);
    $this->brain = new class implements AgentBrain
    {
        public ?AgentAnswer $next = null;

        public array $systems = [];

        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            $this->systems[] = $system;

            return $this->next ?? new AgentAnswer('Coral Cay is listed at USD 2,500,000. Would you like the ownership guide?', 'buyer_question', false, '', 'fake');
        }
    };
    app()->instance(AgentBrain::class, $this->brain);
    $this->island = Island::factory()->create(['title' => ['en' => 'Coral Cay'], 'sale_price' => 2500000, 'sale_currency' => 'USD', 'listing_type' => 'sale', 'status' => 'live']);
});

it('answers a signed-in customer straight away in Ask us, from the listing', function () {
    $this->actingAs($this->customer)->get(route('account.assistant', ['island' => $this->island->slug]))->assertOk()->assertSee('Coral Cay');
    $this->actingAs($this->customer)->post(route('account.assistant.store'), ['message' => 'Hello, how much is it?'])->assertRedirect();

    $chat = AgentChat::sole();
    expect($chat->user_id)->toBe($this->customer->id)->and(collect($chat->messages)->pluck('role')->all())->toBe(['user', 'assistant'])
        ->and($chat->handed_off_at)->toBeNull()->and(Conversation::count())->toBe(0);
    $this->actingAs($this->customer)->get(route('account.assistant.messages'))->assertOk()->assertSee('USD 2,500,000');
});

it('brings our team into the same chat when a person is needed, and the team answers there', function () {
    AccountChatMessage::chatFor($this->customer)->update(['island_id' => $this->island->id]);
    $this->actingAs($this->customer)->post(route('account.assistant.store'), ['message' => 'I would like to make an offer of USD 2m.'])->assertRedirect();

    $chat = AgentChat::sole();
    expect($chat->handed_off_at)->not->toBeNull()->and(Task::count())->toBe(1)->and($this->brain->systems)->toBe([]);
    Notification::assertSentOnDemand(DealNeedsYou::class);
    $conversation = Conversation::where('channel', 'site')->sole();
    expect($conversation->contact_key)->toBe('chat:'.$chat->id)->and($conversation->unread)->toBe(1);

    $this->actingAs($this->customer)->post(route('account.assistant.store'), ['message' => 'Also, can I visit in March?'])->assertRedirect(route('account.assistant').'#latest');
    expect($conversation->fresh()->unread)->toBe(2)->and(count($chat->fresh()->messages))->toBe(2);

    Livewire::actingAs($this->admin)->test(ManageConversations::class)
        ->callTableAction('reply', $conversation->fresh(), ['body' => 'Thank you Ana, Vishal will call you today.'])->assertHasNoTableActionErrors()->assertNotified('Sent to '.$conversation->fresh()->label());
    expect(collect($chat->fresh()->messages)->last()['role'])->toBe('team')->and($conversation->fresh()->unread)->toBe(0);
    Notification::assertSentTo($this->customer, TeamAnsweredChat::class);
    $this->actingAs($this->customer)->get(route('account.assistant.messages'))->assertSee('Vishal will call you today')->assertSee('The Unique Island team');
});

it('sends the chat straight to our team when the agent is off, and keeps each customer\'s chat to themselves', function () {
    config(['agent.enabled' => false]);
    $this->actingAs($this->customer)->post(route('account.assistant.store'), ['message' => 'Is the island still for sale?'])->assertRedirect(route('account.assistant').'#latest');
    expect(AgentChat::sole()->handed_off_at)->not->toBeNull()->and(Conversation::where('channel', 'site')->count())->toBe(1);

    $other = User::factory()->create();
    $this->actingAs($other)->get(route('account.assistant'))->assertOk()->assertDontSee('Is the island still for sale?');
    auth()->logout();
    $this->get(route('account.assistant'))->assertRedirect();
});

it('shows a general question on the public page only after the owner approves the answer, including the agent\'s draft', function () {
    $this->post(route('questions.store'), ['question' => 'Do I need a local company to own land there?', 'asker_name' => 'Sam'])->assertRedirect()->assertSessionHas('status');
    $question = IslandQuestion::sole();
    expect($question->island_id)->toBeNull()->and($question->status)->toBe('pending');
    $this->get(route('questions.index'))->assertOk()->assertDontSee('Do I need a local company');

    $this->brain->next = new AgentAnswer("Foreigners usually cannot own land there directly; a local lawyer can explain the options.\n\nThe Unique Island team", 'general', false, '', 'fake');
    $this->artisan('agent:run')->assertSuccessful();
    expect($question->fresh()->status)->toBe('review')->and($question->fresh()->answer)->not->toContain('The Unique Island team');
    $this->get(route('questions.index'))->assertDontSee('Do I need a local company');

    Livewire::actingAs($this->admin)->test(ListIslandQuestions::class)->callTableAction('approve', $question)->assertHasNoTableActionErrors();
    expect($question->fresh()->status)->toBe('published');
    $this->get(route('questions.index'))->assertSee('Do I need a local company')->assertSee('a local lawyer can explain');

    // A question about money or a deal is left for a person, and the agent tries a question at most once a day.
    $money = IslandQuestion::create(['question' => 'Should I pay the deposit by bank transfer?', 'status' => 'pending']);
    $this->artisan('agent:run');
    expect($money->fresh()->status)->toBe('pending')->and($money->fresh()->answer)->toBeNull();
});

it('lets the owner answer a general question directly, and publishes host answers at once when approval is off', function () {
    $question = IslandQuestion::create(['question' => 'How long does buying an island usually take?', 'status' => 'pending']);
    Livewire::actingAs($this->admin)->test(ListIslandQuestions::class)
        ->callTableAction('answer', $question, ['answer' => 'Often three to six months, depending on the country.'])->assertHasNoTableActionErrors();
    expect($question->fresh()->status)->toBe('published');

    config(['agent.qa_needs_approval' => false]);
    $host = $this->island->host;
    $host->update(['status' => 'approved']);
    $host->user->assignRole('host');
    $asked = IslandQuestion::create(['island_id' => $this->island->id, 'question' => 'Is there a jetty?', 'status' => 'pending']);
    $this->actingAs($host->user)->post(route('host.questions.answer', $asked), ['answer' => 'Yes, a new one.'])->assertRedirect();
    expect($asked->fresh()->status)->toBe('published');
});
