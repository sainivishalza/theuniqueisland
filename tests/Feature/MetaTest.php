<?php

use App\Actions\Inbox\ReplyInConversation;
use App\Actions\Social\DraftSocialPost;
use App\Filament\Pages\ManageMeta;
use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Filament\Resources\SocialPosts\Pages\ManageSocialPosts;
use App\Models\AgentDraft;
use App\Models\ChannelMessage;
use App\Models\Conversation;
use App\Models\Island;
use App\Models\SocialPost;
use App\Models\User;
use App\Settings\MetaSettings;
use App\Support\Agent\AgentAnswer;
use App\Support\Agent\AgentBrain;
use App\Support\ChannelNotConnected;
use App\Support\Channels\ChannelRefused;
use App\Support\Channels\Meta;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->app_ = function () {
        $s = app(MetaSettings::class);
        $s->app_id = '1122334455';
        $s->app_secret = 'meta-app-secret-xyz';
        $s->verify_token = 'meta-verify-token-123456';
        $s->save();
    };
    $this->connect = function () {
        ($this->app_)();
        $s = app(MetaSettings::class);
        $s->enabled = true;
        $s->user_token = 'EAAU-user-token-long';
        $s->user_token_expires_at = now()->addDays(55)->toIso8601String();
        $s->page_id = '555';
        $s->page_name = 'The Unique Island';
        $s->page_token = 'EAAP-page-token-secret';
        $s->ig_user_id = '777';
        $s->ig_username = 'theuniqueisland';
        $s->save();
    };
    $this->webhook = function (array $payload, string $secret = 'meta-app-secret-xyz') {
        $body = json_encode($payload);

        return $this->call('POST', route('webhooks.meta'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret)], $body);
    };
    $this->dm = fn (string $mid = 'm_1', string $from = '9001', string $text = 'Is Coral Cay still for sale?') => ['object' => 'page', 'entry' => [['id' => '555', 'messaging' => [
        ['sender' => ['id' => $from], 'recipient' => ['id' => '555'], 'timestamp' => now()->timestamp * 1000, 'message' => ['mid' => $mid, 'text' => $text]],
    ]]]];
});

it('keeps Meta tokens encrypted and never shows a secret on the admin page', function () {
    ($this->connect)();
    foreach (['app_secret', 'user_token', 'page_token'] as $name) {
        expect((string) DB::table('settings')->where('group', 'meta')->where('name', $name)->value('payload'))->not->toContain('secret')->not->toContain('EAA');
    }
    Livewire::actingAs($this->admin)->test(ManageMeta::class)->assertOk()
        ->assertDontSee('meta-app-secret-xyz')->assertDontSee('EAAP-page-token-secret')->assertDontSee('EAAU-user-token-long')
        ->assertSee('Connected to the Page "The Unique Island" and Instagram @theuniqueisland.')
        ->fillForm(['enabled' => true, 'app_id' => '1122334455', 'app_secret' => '', 'verify_token' => '', 'graph_version' => 'v23.0'])->call('save')->assertHasNoFormErrors();
    app()->forgetInstance(MetaSettings::class);
    $s = app(MetaSettings::class);
    expect($s->app_secret)->toBe('meta-app-secret-xyz')->and($s->page_token)->toBe('EAAP-page-token-secret')->and($s->pageConnected())->toBeTrue();

    $host = User::factory()->create();
    $host->assignRole('host');
    $this->actingAs($host)->get(ManageMeta::getUrl())->assertForbidden();
    $this->actingAs($host)->get(route('admin.meta.connect'))->assertForbidden();
});

it('connects with Meta\'s own sign-in, never a password, and picks the only Page', function () {
    ($this->app_)();
    $redirect = $this->actingAs($this->admin)->get(route('admin.meta.connect'))->assertRedirect();
    $url = $redirect->headers->get('Location');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    expect($url)->toStartWith('https://www.facebook.com/v23.0/dialog/oauth?')->and($query['client_id'])->toBe('1122334455')->and($query['scope'])->toContain('pages_messaging');

    $this->get(route('admin.meta.callback', ['state' => 'forged', 'code' => 'abc']))->assertForbidden();

    Http::fake([
        'graph.facebook.com/v23.0/oauth/access_token*' => Http::response(['access_token' => 'EAAU-user-token-long', 'expires_in' => 5184000]),
        'graph.facebook.com/v23.0/me/accounts*' => Http::response(['data' => [['id' => '555', 'name' => 'The Unique Island', 'access_token' => 'EAAP-page-token-secret', 'instagram_business_account' => ['id' => '777', 'username' => 'theuniqueisland']]]]),
        'graph.facebook.com/v23.0/555/subscribed_apps' => Http::response(['success' => true]),
    ]);
    $this->actingAs($this->admin)->get(route('admin.meta.connect'));
    $state = session('meta_oauth_state');
    $this->get(route('admin.meta.callback', ['state' => $state, 'code' => 'abc']))->assertRedirect(ManageMeta::getUrl());

    app()->forgetInstance(MetaSettings::class);
    $s = app(MetaSettings::class);
    expect($s->pageConnected())->toBeTrue()->and($s->instagramConnected())->toBeTrue()->and($s->page_token)->toBe('EAAP-page-token-secret');
    Http::assertSent(fn ($request) => str_contains($request->url(), '555/subscribed_apps'));
});

it('files signed Messenger messages and Instagram comments in their own tabs, once each', function () {
    ($this->connect)();
    ($this->webhook)(($this->dm)())->assertOk();
    ($this->webhook)(($this->dm)())->assertOk(); // Meta retries: filed once
    ($this->webhook)(($this->dm)('m_echo', '555', 'our own message'))->assertOk(); // our own Page: skipped
    ($this->webhook)(($this->dm)('m_2'), 'wrong-secret')->assertForbidden();
    ($this->webhook)(['object' => 'instagram', 'entry' => [['id' => '777', 'changes' => [['field' => 'comments', 'value' => ['id' => 'c_1', 'text' => 'How big is it?', 'from' => ['id' => '4242', 'username' => 'sea_lover']]]]]]])->assertOk();

    $fb = Conversation::where('channel', 'facebook')->sole();
    $ig = Conversation::where('channel', 'instagram')->sole();
    expect($fb->contact_key)->toBe('dm:9001')->and($fb->channelMessages()->count())->toBe(1)
        ->and($ig->contact_key)->toBe('comments:4242')->and($ig->contact_name)->toBe('sea_lover')->and($ig->channelMessages()->sole()->kind)->toBe('comment');
});

it('drafts a reply with the agent and answers only on the same channel when the owner presses send', function () {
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
            return new AgentAnswer('Yes, it is still listed. Would you like the details?', 'buyer_question', false, '', 'fake');
        }
    });
    ($this->webhook)(($this->dm)())->assertOk();
    ($this->webhook)(['object' => 'instagram', 'entry' => [['id' => '777', 'changes' => [['field' => 'comments', 'value' => ['id' => 'c_1', 'text' => 'How big is it?', 'from' => ['id' => '4242', 'username' => 'sea_lover']]]]]]])->assertOk();
    Http::fake(['graph.facebook.com/*' => fn () => Http::response(['message_id' => 'm_'.uniqid(), 'id' => 'c_'.uniqid()])]);
    $this->artisan('agent:run')->assertSuccessful();
    $fb = Conversation::where('channel', 'facebook')->sole();
    $ig = Conversation::where('channel', 'instagram')->sole();
    $draft = AgentDraft::where('conversation_id', $fb->id)->sole();
    expect(AgentDraft::where('conversation_id', $ig->id)->count())->toBe(1);
    Http::assertNothingSent();

    Livewire::actingAs($this->admin)->test(ManageConversations::class)
        ->callTableAction('reply', $fb, ['draft_id' => $draft->id, 'body' => 'Yes, it is. Shall I send the details?'])->assertHasNoTableActionErrors()
        ->callTableAction('reply', $ig, ['body' => 'About 12 hectares, all the details are on the listing.'])->assertHasNoTableActionErrors();

    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v23.0/555/messages') && $r['recipient']['id'] === '9001' && $r['message']['text'] === 'Yes, it is. Shall I send the details?' && $r->hasHeader('Authorization', 'Bearer EAAP-page-token-secret'));
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v23.0/c_1/replies') && $r['message'] === 'About 12 hectares, all the details are on the listing.');
    expect($draft->fresh()->status)->toBe('sent')->and(ChannelMessage::where('direction', 'out')->count())->toBe(2);

    // Messenger allows no free reply after 24 hours.
    ChannelMessage::where('conversation_id', $fb->id)->update(['sent_at' => now()->subHours(25)]);
    expect(fn () => app(ReplyInConversation::class)($fb->fresh(), $this->admin, 'Hello again'))->toThrow(ChannelRefused::class);
});

it('never sends or posts while Facebook and Instagram are not connected', function () {
    $conversation = Conversation::record('facebook', 'dm:9001', null, 'Hi', now(), true);
    ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'in', 'body' => 'Hi', 'external_id' => 'm_1', 'sent_at' => now()]);
    Http::fake();
    expect(fn () => app(ReplyInConversation::class)($conversation, $this->admin, 'Hello'))->toThrow(ChannelNotConnected::class);
    ($this->app_)();
    ($this->webhook)(($this->dm)('m_9'))->assertOk();
    expect(ChannelMessage::count())->toBe(1);
    Http::assertNothingSent();
    Livewire::actingAs($this->admin)->test(ManageConversations::class)->assertTableActionDisabled('reply', $conversation);
});

it('writes post drafts from a listing and publishes only what the owner approves', function () {
    Storage::fake('public');
    ($this->connect)();
    $island = Island::factory()->create(['status' => 'live', 'is_private' => false, 'title' => ['en' => 'Coral Cay'], 'area_ha' => 12]);
    $island->addMedia(UploadedFile::fake()->image('a.jpg', 1200, 800))->toMediaCollection('photos');
    $private = Island::factory()->create(['status' => 'draft']);

    Livewire::actingAs($this->admin)->test(ManageSocialPosts::class)
        ->callAction('draftFromListing', ['island_id' => $island->id, 'channels' => ['facebook', 'instagram'], 'language' => 'en'])->assertHasNoActionErrors();
    expect(fn () => app(DraftSocialPost::class)($private, 'facebook'))->toThrow(ChannelRefused::class);
    $fb = SocialPost::where('channel', 'facebook')->sole();
    $ig = SocialPost::where('channel', 'instagram')->sole();
    expect($fb->status)->toBe('draft')->and($fb->caption)->toContain('Coral Cay')->toContain(route('islands.show', $island->slug))->and($ig->image_url)->toEndWith('.jpg');

    Http::fake(['graph.facebook.com/*' => Http::response(['id' => 'x1', 'post_id' => '555_1'])]);
    $this->artisan('social:publish')->assertSuccessful();
    Http::assertNothingSent(); // drafts are never posted by themselves

    Livewire::actingAs($this->admin)->test(ManageSocialPosts::class)
        ->callTableAction('publish', $fb)->assertHasNoTableActionErrors()
        ->callTableAction('schedule', $ig, ['scheduled_at' => now()->addHour()->format('Y-m-d H:i')])->assertHasNoTableActionErrors();
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/555/photos'));
    expect($fb->fresh()->status)->toBe('published')->and($ig->fresh()->status)->toBe('scheduled')->and($ig->fresh()->approved_by)->toBe($this->admin->id);

    $this->artisan('social:publish');
    expect($ig->fresh()->status)->toBe('scheduled'); // not yet its time
    $this->travel(2)->hours();
    $this->artisan('social:publish');
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/777/media') && $r['image_url'] === $ig->image_url);
    Http::assertSent(fn ($r) => str_ends_with($r->url(), '/777/media_publish'));
    expect($ig->fresh()->status)->toBe('published');
});

it('imports old Messenger chats once, without sending anything or marking them unread', function () {
    ($this->connect)();
    $old = now()->subDays(40);
    Http::fake([
        '*/555/conversations?platform=messenger*' => Http::response(['data' => [[
            'participants' => ['data' => [['id' => '555', 'name' => 'Page'], ['id' => '9001', 'name' => 'Maria']]],
            'messages' => ['data' => [
                ['id' => 'm_new', 'message' => 'We will check.', 'from' => ['id' => '555'], 'created_time' => $old->copy()->addHour()->toIso8601String()],
                ['id' => 'm_old', 'message' => 'Is it for sale?', 'from' => ['id' => '9001'], 'created_time' => $old->toIso8601String()],
            ]],
        ]]]),
        '*platform=instagram*' => Http::response(['error' => ['message' => 'No access']], 400),
    ]);

    $first = app(Meta::class)->importHistory();
    $again = app(Meta::class)->importHistory();

    $conversation = Conversation::sole();
    expect($first['messages'])->toBe(2)->and($first['problems'])->toBe(['Instagram: Meta answered: No access'])
        ->and($again['messages'])->toBe(0)
        ->and($conversation->contact_key)->toBe('dm:9001')->and($conversation->contact_name)->toBe('Maria')
        ->and($conversation->unread)->toBe(0)->and($conversation->last_preview)->toBe('You: We will check.')
        ->and(ChannelMessage::where('external_id', 'm_old')->sole()->direction)->toBe('in')
        ->and(ChannelMessage::where('created_at', '>=', now()->subDay())->count())->toBe(0);
    Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    $this->artisan('meta:import')->expectsOutputToContain('0 message(s) from 0 chat(s) imported.')->assertFailed();
    expect(fn () => app(Meta::class)->reply($conversation, 'Hello'))->toThrow(ChannelRefused::class, '24 hours');
});

it('asks for the webhook permission and says when a Page could not be subscribed', function () {
    ($this->connect)();
    expect(Meta::SCOPES)->toContain('pages_manage_metadata');
    Http::fake([
        '*me/accounts*' => Http::response(['data' => [['id' => '555', 'name' => 'Page', 'access_token' => 'EAAP-new']]]),
        '*subscribed_apps*' => Http::response(['error' => ['message' => 'Requires pages_manage_metadata']], 403),
    ]);
    expect(app(Meta::class)->selectPage('555'))->toBe('Requires pages_manage_metadata');
});

it('knows our own Instagram messages even under another id', function () {
    ($this->connect)();
    Http::fake([
        '*platform=messenger*' => Http::response(['data' => []]),
        '*platform=instagram*' => Http::response(['data' => [[
            'participants' => ['data' => [['id' => '17001', 'username' => 'theuniqueisland'], ['id' => '8001', 'username' => 'guest']]],
            'messages' => ['data' => [['id' => 'ig_1', 'message' => 'Welcome', 'from' => ['id' => '17001', 'username' => 'theuniqueisland'], 'created_time' => now()->subDays(3)->toIso8601String()]]],
        ]]]),
    ]);

    app(Meta::class)->importHistory();

    expect(Conversation::sole()->contact_key)->toBe('dm:8001')->and(ChannelMessage::sole()->direction)->toBe('out');
});

it('shows the link of a shared reel, on import and for one filed earlier without it', function () {
    ($this->connect)();
    Http::fake([
        '*/conversations*' => Http::response(['data' => [['participants' => ['data' => [['id' => '999', 'name' => 'Ana']]], 'messages' => ['data' => [
            ['id' => 'm-new', 'message' => '', 'from' => ['id' => '999'], 'created_time' => now()->toIso8601String()],
            ['id' => 'm-old', 'message' => '', 'from' => ['id' => '999'], 'created_time' => now()->subHour()->toIso8601String()],
        ]]]]]),
        '*/m-new*' => Http::response(['shares' => ['data' => [['link' => 'https://www.instagram.com/reel/ABC/']]]]),
        '*/m-old*' => Http::response(['is_unsupported' => true]),
    ]);
    $chat = Conversation::record('instagram', 'dm:999', 'Ana', 'x', now()->subHour(), true);
    ChannelMessage::create(['conversation_id' => $chat->id, 'direction' => 'in', 'body' => '[attachment or removed message: open Instagram to see it]', 'external_id' => 'm-old', 'sent_at' => now()->subHour()]);

    app(Meta::class)->importHistory();

    expect(ChannelMessage::where('external_id', 'm-new')->value('body'))->toBe('Reel: https://www.instagram.com/reel/ABC/')
        ->and(ChannelMessage::where('external_id', 'm-old')->value('body'))->toContain('does not let other apps');
});
