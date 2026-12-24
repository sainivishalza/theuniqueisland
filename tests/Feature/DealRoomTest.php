<?php

use App\Actions\Deals\InvitePartner;
use App\Actions\Deals\PostDealMessage;
use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Filament\Resources\Providers\Pages\ManageProviders;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\DealMessage;
use App\Models\Host;
use App\Models\Island;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DealMessageWaiting;
use App\Support\DealRoom;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Notification::fake();
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->buyer = User::factory()->create(['email' => 'ana@buyer.test', 'name' => 'Ana Lopez']);
    $this->broker = User::factory()->create(['email' => 'broker@brokers.test']);
    $this->broker->assignRole('host');
    $host = Host::factory()->create(['user_id' => $this->broker->id, 'display_name' => 'Coral Brokers', 'status' => 'approved']);
    $this->island = Island::factory()->create(['host_id' => $host->id, 'title' => ['en' => 'Coral Cay']]);
    $this->firm = Provider::create(['kind' => 'lawyer', 'name' => 'Reyes Law', 'country_code' => 'PH', 'email' => 'office@reyes.test', 'contact' => 'office@reyes.test', 'is_published' => true, 'consented_on' => today()]);
    app(InvitePartner::class)($this->firm);
    $this->partner = $this->firm->fresh()->user;
    $this->deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $host->id, 'buyer_name' => 'Ana Lopez', 'buyer_email' => 'Ana@Buyer.test', 'provider_id' => $this->firm->id]);
    $this->outsider = User::factory()->create();
});

it('opens a deal chat only to the buyer, the broker, the partner firm on the deal and our team', function () {
    foreach ([$this->buyer, $this->broker, $this->partner, $this->admin] as $member) {
        $this->actingAs($member)->get(route('deals.show', $this->deal))->assertOk()->assertSee('Coral Cay');
    }
    $this->actingAs($this->outsider)->get(route('deals.show', $this->deal))->assertForbidden();
    $this->actingAs($this->outsider)->get(route('deals.messages', $this->deal))->assertForbidden();
    $this->actingAs($this->outsider)->post(route('deals.messages.store', $this->deal), ['body' => 'Hi'])->assertForbidden();

    // The same email without a verified address is not the buyer.
    $twin = User::factory()->unverified()->create(['email' => 'ana@buyer.test.other']);
    $twin->forceFill(['email' => 'ANA@buyer.test'])->saveQuietly();
    expect(DealRoom::roleFor($twin->fresh(), $this->deal))->toBeNull();

    // A firm taken off the deal loses it.
    $this->deal->update(['provider_id' => null]);
    $this->actingAs($this->partner->fresh())->get(route('deals.show', $this->deal))->assertForbidden();
    expect(DealRoom::dealsFor($this->outsider)->count())->toBe(0)
        ->and(DealRoom::dealsFor($this->buyer)->pluck('id')->all())->toBe([$this->deal->id]);
});

it('posts messages that show names but never anyone\'s email, files them in the admin inbox and emails members who are away', function () {
    $this->actingAs($this->buyer)->post(route('deals.messages.store', $this->deal), ['body' => 'Hello, is the title clean?'])->assertRedirect();

    $message = DealMessage::sole();
    expect($message->role)->toBe('buyer')->and($message->body)->toBe('Hello, is the title clean?');
    $conversation = Conversation::where('channel', 'deal')->sole();
    expect($conversation->contact_key)->toBe('deal:'.$this->deal->id)->and($conversation->unread)->toBe(1)
        ->and($conversation->thread()[0]['body'])->toBe('Hello, is the title clean?');

    Notification::assertSentTo([$this->broker, $this->partner], DealMessageWaiting::class);
    Notification::assertNotSentTo($this->buyer, DealMessageWaiting::class);

    // A second message within the hour sends no second email.
    app(PostDealMessage::class)($this->deal, $this->buyer, 'Also, is there water?');
    Notification::assertSentToTimes($this->broker, DealMessageWaiting::class, 1);

    $this->actingAs($this->partner)->get(route('deals.show', $this->deal))->assertOk()
        ->assertSee('Ana')->assertSee('is the title clean?', false)
        ->assertDontSee('ana@buyer.test')->assertDontSee('broker@brokers.test');
});

it('lets a member report a message or block another member in that deal, and tells our team', function () {
    app(PostDealMessage::class)($this->deal, $this->broker, 'Send the deposit to my own account today.');
    $message = DealMessage::sole();

    $this->actingAs($this->buyer)->post(route('deals.messages.report', [$this->deal, $message]))->assertRedirect();
    expect($message->fresh()->reported_at)->not->toBeNull()->and(Task::count())->toBe(1);

    $this->actingAs($this->buyer)->post(route('deals.block', [$this->deal, $this->broker]))->assertRedirect();
    $this->actingAs($this->buyer)->get(route('deals.messages', $this->deal))->assertOk()->assertDontSee('Send the deposit');
    $this->actingAs($this->admin)->get(route('deals.messages', $this->deal))->assertOk()->assertSee('Send the deposit');

    // A blocked member's next message emails nobody who blocked them, and staff cannot be blocked.
    Notification::fake();
    app(PostDealMessage::class)($this->deal, $this->broker, 'Hello again');
    Notification::assertNotSentTo($this->buyer, DealMessageWaiting::class);
    app(PostDealMessage::class)($this->deal, $this->admin, 'Our team is here.');
    $this->actingAs($this->buyer)->post(route('deals.block', [$this->deal, $this->admin]))->assertStatus(422);
});

it('limits how many messages one person can post in an hour', function () {
    for ($i = 0; $i < PostDealMessage::PER_HOUR; $i++) {
        app(PostDealMessage::class)($this->deal, $this->buyer, 'Message '.$i);
    }
    expect(fn () => app(PostDealMessage::class)($this->deal, $this->buyer, 'One more'))->toThrow(RuntimeException::class);
    expect(fn () => app(PostDealMessage::class)($this->deal, $this->outsider, 'Hi'))->toThrow(AuthorizationException::class);
});

it('lets our team answer a deal chat from the admin inbox, only in that deal', function () {
    app(PostDealMessage::class)($this->deal, $this->buyer, 'Any news?');
    $conversation = Conversation::where('channel', 'deal')->sole();

    // Through the inbox screen itself, where a deal chat has no subject field.
    Livewire::actingAs($this->admin)->test(ManageConversations::class)
        ->callTableAction('reply', $conversation, ['body' => 'Yes, the lawyer is checking the title.'])->assertHasNoTableActionErrors()->assertNotified('Sent to '.$conversation->fresh()->label());

    $reply = DealMessage::latest('id')->first();
    expect($reply->role)->toBe('admin')->and($reply->deal_id)->toBe($this->deal->id)->and($conversation->fresh()->unread)->toBe(0);
});

it('invites only published partner firms, and gives them an area with only their own deals', function () {
    Notification::assertSentTo($this->partner, ResetPassword::class);
    expect($this->partner->hasRole('partner'))->toBeTrue()->and($this->firm->fresh()->user_id)->toBe($this->partner->id);

    $hidden = Provider::create(['kind' => 'lawyer', 'name' => 'Not yet', 'country_code' => 'PH', 'email' => 'x@notyet.test', 'contact' => 'x', 'is_published' => false]);
    expect(fn () => app(InvitePartner::class)($hidden))->toThrow(RuntimeException::class);
    $staff = Provider::create(['kind' => 'lawyer', 'name' => 'Staff', 'country_code' => 'PH', 'email' => $this->admin->email, 'contact' => 'x', 'is_published' => true, 'consented_on' => today()]);
    expect(fn () => app(InvitePartner::class)($staff))->toThrow(RuntimeException::class);

    $other = Deal::create(['buyer_name' => 'Ben', 'buyer_email' => 'ben@buyer.test']);
    $this->actingAs($this->partner)->get(route('partner.dashboard'))->assertOk()->assertSee('Reyes Law')->assertSee('Coral Cay')
        ->assertDontSee('deals/'.$other->id);
    $this->actingAs($this->outsider)->get(route('partner.dashboard'))->assertForbidden();

    $this->firm->update(['is_published' => false]);
    $this->actingAs($this->partner)->get(route('partner.dashboard'))->assertForbidden();

    Livewire::actingAs($this->admin)->test(ManageProviders::class)->assertTableActionHidden('invitePartner', $this->firm->fresh());
});

it('lists a member\'s deal chats in their account', function () {
    $this->actingAs($this->broker)->get(route('deals.index'))->assertOk()->assertSee('Coral Cay')->assertSee(route('deals.show', $this->deal));
    $this->actingAs($this->outsider)->get(route('deals.index'))->assertOk()->assertSee('No deal chats yet.');
});
