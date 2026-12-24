<?php

use App\Actions\Inbox\ReplyInConversation;
use App\Filament\Pages\ManageWhatsApp;
use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Models\AgentDraft;
use App\Models\ChannelMessage;
use App\Models\Conversation;
use App\Models\User;
use App\Settings\WhatsAppSettings;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\ChannelNotConnected;
use App\Support\Channels\ChannelRefused;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->connect = function () {
        $s = app(WhatsAppSettings::class);
        $s->enabled = true;
        $s->phone_number_id = '1234567890';
        $s->business_account_id = '999';
        $s->access_token = 'EAAG-secret-token-abcd';
        $s->verify_token = 'verify-me-please-123456';
        $s->app_secret = 'app-secret-xyz';
        $s->save();
    };
    $this->payload = fn (string $id = 'wamid.1', string $text = 'Hi, is Coral Cay still for sale?') => ['object' => 'whatsapp_business_account', 'entry' => [['id' => '999', 'changes' => [['field' => 'messages', 'value' => [
        'messaging_product' => 'whatsapp', 'metadata' => ['phone_number_id' => '1234567890'],
        'contacts' => [['wa_id' => '15550001111', 'profile' => ['name' => 'Ben']]],
        'messages' => [['from' => '15550001111', 'id' => $id, 'timestamp' => (string) now()->timestamp, 'type' => 'text', 'text' => ['body' => $text]]],
    ]]]]]];
    $this->post = function (array $payload, ?string $secret = 'app-secret-xyz') {
        $body = json_encode($payload);

        return $this->call('POST', route('webhooks.whatsapp'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, (string) $secret)], $body);
    };
});

it('stays off and empty until the owner connects it, and keeps the token encrypted', function () {
    expect(app(WhatsAppSettings::class)->connected())->toBeFalse();
    ($this->connect)();
    $stored = DB::table('settings')->where('group', 'whatsapp')->where('name', 'access_token')->value('payload');
    expect($stored)->not->toContain('EAAG-secret-token')->and(app(WhatsAppSettings::class)->connected())->toBeTrue();
});

it('answers Meta\'s webhook check only with the right verify token', function () {
    ($this->connect)();
    $this->get(route('webhooks.whatsapp.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'verify-me-please-123456', 'hub.challenge' => 'abc123']))->assertOk()->assertSeeText('abc123');
    $this->get(route('webhooks.whatsapp.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'wrong', 'hub.challenge' => 'abc123']))->assertForbidden();
});

it('files signed messages in Inbox, WhatsApp, once each, and refuses unsigned ones', function () {
    ($this->connect)();
    ($this->post)(($this->payload)())->assertOk();
    ($this->post)(($this->payload)())->assertOk(); // Meta retries: filed once
    ($this->post)(($this->payload)('wamid.2', 'Forged'), 'wrong-secret')->assertForbidden();

    $conversation = Conversation::where('channel', 'whatsapp')->sole();
    expect($conversation->contact_key)->toBe('15550001111')->and($conversation->contact_name)->toBe('Ben')->and($conversation->unread)->toBe(1)
        ->and(ChannelMessage::count())->toBe(1)->and($conversation->thread()[0]['body'])->toBe('Hi, is Coral Cay still for sale?');
});

it('drafts a reply with the agent and sends it only when the owner presses send, inside WhatsApp\'s 24 hours', function () {
    ($this->connect)();
    config(['agent.enabled' => true]);
    app()->instance(AgentBrain::class, new class implements AgentBrain
    {
        public function configured(): bool
        {
            return true;
        }

        public function answer(string $system, array $messages): AgentAnswer
        {
            return new AgentAnswer('Yes, Coral Cay is still listed. Would you like the details?', 'buyer_question', false, '', 'fake');
        }
    });
    ($this->post)(($this->payload)())->assertOk();
    $this->artisan('agent:run')->assertSuccessful();
    $conversation = Conversation::where('channel', 'whatsapp')->sole();
    $draft = AgentDraft::where('conversation_id', $conversation->id)->sole();
    expect($draft->status)->toBe('draft');
    Http::assertNothingSent();

    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.out1']]])]);
    Livewire::actingAs($this->admin)->test(ManageConversations::class)
        ->assertTableActionEnabled('reply', $conversation)
        ->callTableAction('reply', $conversation, ['draft_id' => $draft->id, 'body' => 'Yes, it is. Shall I send the details?'])->assertHasNoTableActionErrors();

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v23.0/1234567890/messages') && $request['to'] === '15550001111'
        && $request['text']['body'] === 'Yes, it is. Shall I send the details?' && $request->hasHeader('Authorization', 'Bearer EAAG-secret-token-abcd'));
    expect($draft->fresh()->status)->toBe('sent')->and(ChannelMessage::where('direction', 'out')->sole()->external_id)->toBe('wamid.out1');

    // After 24 hours WhatsApp allows no free reply.
    ChannelMessage::where('direction', 'in')->update(['sent_at' => now()->subHours(25)]);
    expect(fn () => app(ReplyInConversation::class)($conversation->fresh(), $this->admin, 'Hello again'))->toThrow(ChannelRefused::class);
});

it('never sends while WhatsApp is off', function () {
    $conversation = Conversation::record('whatsapp', '15550001111', 'Ben', 'Hi', now(), true);
    ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'in', 'body' => 'Hi', 'sent_at' => now()]);
    Http::fake();
    expect(fn () => app(ReplyInConversation::class)($conversation, $this->admin, 'Hello'))->toThrow(ChannelNotConnected::class);
    Http::assertNothingSent();
    Livewire::actingAs($this->admin)->test(ManageConversations::class)->assertTableActionDisabled('reply', $conversation);
});

it('lets an admin connect and test WhatsApp without the token ever being shown again', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['verified_name' => 'The Unique Island', 'display_phone_number' => '+63 900 000 0000'])]);
    Livewire::actingAs($this->admin)->test(ManageWhatsApp::class)->assertOk()
        ->fillForm(['enabled' => true, 'phone_number_id' => '1234567890', 'business_account_id' => '999', 'access_token' => 'EAAG-secret-token-abcd', 'verify_token' => 'verify-me-please-123456', 'app_secret' => 'app-secret-xyz', 'graph_version' => 'v23.0'])
        ->call('save')->assertHasNoFormErrors();

    $page = Livewire::actingAs($this->admin)->test(ManageWhatsApp::class)->assertDontSee('EAAG-secret-token-abcd')->assertDontSee('app-secret-xyz')->assertSee('Saved. Leave empty to keep it.');
    $page->fillForm(['enabled' => true, 'phone_number_id' => '1234567890', 'access_token' => '', 'verify_token' => '', 'app_secret' => '', 'graph_version' => 'v23.0'])->call('save')->assertHasNoFormErrors();
    app()->forgetInstance(WhatsAppSettings::class);
    expect(app(WhatsAppSettings::class)->access_token)->toBe('EAAG-secret-token-abcd');

    $page->callAction('test');
    Http::assertSent(fn ($request) => str_contains($request->url(), '/v23.0/1234567890'));

    $host = User::factory()->create();
    $host->assignRole('host');
    $this->actingAs($host)->get(ManageWhatsApp::getUrl())->assertForbidden();
});
