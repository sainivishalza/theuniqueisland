<?php

use App\Actions\Mail\BrokerMail;
use App\Filament\Pages\ManageAgent;
use App\Models\AgentDraft;
use App\Models\Host;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DealNeedsYou;
use App\Settings\AgentSettings;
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
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

it('lets an admin switch the agent and its parts on and off without touching server files', function () {
    expect(app(AgentSettings::class)->enabled)->toBeFalse()->and(app(AgentSettings::class)->outreach_per_day)->toBe(20);

    Livewire::actingAs($this->admin)->test(ManageAgent::class)->assertOk()->assertSee('No AI provider is set up yet')
        ->fillForm(['enabled' => true, 'alert_email' => 'owner@example.test', 'batch' => 3, 'handoff_on_judgement' => false, 'chat_enabled' => true, 'chat_max_messages' => 10, 'chat_daily_limit' => 20, 'outreach_enabled' => false, 'outreach_per_day' => 15])
        ->call('save')->assertHasNoFormErrors();

    app()->forgetInstance(AgentSettings::class);
    AgentSettings::applyToConfig();
    expect(config('agent.enabled'))->toBeTrue()->and(config('agent.alert_email'))->toBe('owner@example.test')->and(config('agent.batch'))->toBe(3)->and(config('agent.handoff_on_judgement'))->toBeFalse()
        ->and(config('agent.chat_enabled'))->toBeTrue()->and(config('agent.outreach_enabled'))->toBeFalse()->and(config('agent.outreach_per_day'))->toBe(15);

    // With outreach switched off, no invitations are drafted even though the agent is on.
    Host::factory()->create(['is_broker' => true]);
    $this->artisan('agent:outreach')->expectsOutputToContain('off')->assertSuccessful();
});

it('hands a conversation to the owner when the agent judges a real person is needed, unless that is switched off', function () {
    $brain = new class implements AgentBrain
    {
        public array $systems = [];

        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            $this->systems[] = $system;

            return str_contains($system, 'Needs a person:')
                ? new AgentAnswer('', 'buyer_question', true, 'Needs a person: the buyer wants to plan a visit with our team.', 'fake')
                : new AgentAnswer("Hello, thank you.\n\nThe Unique Island team", 'buyer_question', false, '', 'fake');
        }
    };
    app()->instance(AgentBrain::class, $brain);
    Notification::fake();
    config(['agent.enabled' => true, 'agent.alert_email' => 'owner@example.test']);
    $mail = app(BrokerMail::class);

    config(['agent.handoff_on_judgement' => true]);
    $mail->receive('<j1@x>', 'ana@example.test', 'Ana', 'Next steps', 'We loved the photos. How do we take this further with you?', now());
    $this->artisan('agent:run')->assertSuccessful();
    $draft = AgentDraft::where('to_email', 'ana@example.test')->sole();
    expect($draft->status)->toBe('handed_off')->and($draft->handoff_reason)->toStartWith('Needs a person:')->and(Task::count())->toBe(1);
    Notification::assertSentOnDemand(DealNeedsYou::class);

    config(['agent.handoff_on_judgement' => false]);
    $mail->receive('<j2@x>', 'ben@example.test', 'Ben', 'Next steps', 'We loved the photos. How do we take this further with you?', now());
    $this->artisan('agent:run')->assertSuccessful();
    expect(AgentDraft::where('to_email', 'ben@example.test')->sole()->status)->toBe('draft')
        ->and($brain->systems[1])->not->toContain('Needs a person:');
});

it('keeps the agent settings for admins only', function () {
    $host = User::factory()->create();
    $host->assignRole('host');
    $this->actingAs($host)->get(ManageAgent::getUrl())->assertForbidden();
    $this->actingAs($this->admin)->get(ManageAgent::getUrl())->assertOk()->assertSee('AI agent settings');
});
