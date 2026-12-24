<?php

use App\Actions\Inbox\ReplyInConversation;
use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\AgentDrafts\Pages\ManageAgentDrafts;
use App\Filament\Resources\Conversations\Pages\ManageConversations;
use App\Models\AgentDraft;
use App\Models\ChannelMessage;
use App\Models\Conversation;
use App\Models\MailMessage;
use App\Models\User;
use App\Support\ChannelNotConnected;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

it('files each email under one conversation per person and counts what is unread', function () {
    $mail = app(BrokerMail::class);
    $mail->receive('<a@x>', 'Ana@Example.test', 'Ana Buyer', 'Coral Cay', 'Is there a jetty?', now()->subHour());
    $mail->receive('<b@x>', 'ana@example.test', 'Ana Buyer', 'Coral Cay again', 'And fresh water?', now());

    $conversation = Conversation::sole();
    expect($conversation->channel)->toBe('email')->and($conversation->contact_key)->toBe('ana@example.test')
        ->and($conversation->contact_name)->toBe('Ana Buyer')->and($conversation->unread)->toBe(2)
        ->and($conversation->last_preview)->toBe('Coral Cay again')
        ->and(collect($conversation->thread())->pluck('body')->all())->toBe(['Is there a jetty?', 'And fresh water?']);

    $conversation->markRead();
    expect($conversation->fresh()->unread)->toBe(0)->and(MailMessage::whereNull('read_at')->count())->toBe(0);
});

it('leaves junk mail out of the inbox', function () {
    $message = app(BrokerMail::class)->receive('<c@x>', 'spam@example.test', null, 'Win', 'Prize', now());
    $message->update(['is_spam' => true]);

    expect(Conversation::count())->toBe(0);
});

it('keeps the inbox in step when a sender is moved to junk, a scheduled mail goes out or a mail is deleted', function () {
    $mail = app(BrokerMail::class);
    $first = $mail->receive('<e@x>', 'ben@example.test', 'Ben', 'Hello', 'One', now()->subMinutes(5));
    $mail->receive('<f@x>', 'ben@example.test', 'Ben', 'Hello again', 'Two', now());
    expect(Conversation::sole()->unread)->toBe(2);

    // "Junk" moves everything from the sender in one query.
    MailMessage::where('email', 'ben@example.test')->update(['is_spam' => true]);
    Conversation::syncEmail('ben@example.test');
    expect(Conversation::count())->toBe(0);

    MailMessage::where('email', 'ben@example.test')->update(['is_spam' => false]);
    Conversation::syncEmail('ben@example.test');
    $scheduled = $mail->schedule('ben@example.test', 'Later', 'Sent later', now()->addHour());
    expect(Conversation::sole()->last_preview)->toBe('Hello again');
    $scheduled->update(['direction' => 'out', 'sent_at' => now()->addHour()]);
    expect(Conversation::sole()->last_preview)->toBe('Later');

    $scheduled->delete();
    $first->delete();
    expect(Conversation::sole()->last_preview)->toBe('Hello again')->and(Conversation::sole()->unread)->toBe(1);
});

it('shows a tab for each channel with its unread count and lists only that channel there', function () {
    $email = Conversation::record('email', 'ana@example.test', 'Ana', 'Hi', now(), true);
    $whatsapp = Conversation::record('whatsapp', '+15550001111', 'Ben', 'Hello', now(), true);
    Conversation::record('whatsapp', '+15550001111', 'Ben', 'Still there?', now(), true);

    $page = Livewire::actingAs($this->admin)->test(ManageConversations::class);
    $page->assertCanSeeTableRecords([$email, $whatsapp]);
    $tabs = $page->instance()->getTabs();
    expect(array_keys($tabs))->toBe(['all', 'email', 'whatsapp', 'facebook', 'instagram', 'deal', 'site'])
        ->and($tabs['all']->getBadge())->toEqual(3)->and($tabs['whatsapp']->getBadge())->toEqual(2)->and($tabs['facebook']->getBadge())->toBeNull();

    $page->set('activeTab', 'whatsapp')->assertCanSeeTableRecords([$whatsapp])->assertCanNotSeeTableRecords([$email]);
});

it('sends a reply only to the conversation\'s own person by email, using the agent\'s draft', function () {
    app(BrokerMail::class)->receive('<d@x>', 'ana@example.test', 'Ana', 'Coral Cay', 'Is there a jetty?', now());
    $conversation = Conversation::sole();
    $draft = AgentDraft::create(['source_type' => 'mail', 'source_id' => MailMessage::sole()->id, 'to_email' => 'ana@example.test', 'subject' => 'Re: Coral Cay', 'body' => 'Yes, there is a jetty.', 'status' => 'draft']);

    Livewire::actingAs($this->admin)->test(ManageConversations::class)
        ->callTableAction('reply', $conversation, ['draft_id' => $draft->id, 'subject' => 'Re: Coral Cay', 'body' => 'Yes, there is a jetty. Edited.'])
        ->assertHasNoTableActionErrors();

    $sent = MailMessage::where('direction', 'out')->sole();
    expect($sent->email)->toBe('ana@example.test')->and($sent->body)->toBe('Yes, there is a jetty. Edited.')
        ->and($draft->fresh()->status)->toBe('sent')->and($conversation->fresh()->unread)->toBe(0);
});

it('never sends on a channel that is not connected, and never on another channel', function () {
    $conversation = Conversation::record('instagram', 'ig-123', 'Cara', 'Love this island', now(), true);
    ChannelMessage::create(['conversation_id' => $conversation->id, 'direction' => 'in', 'kind' => 'comment', 'body' => 'Love this island', 'sent_at' => now()]);

    expect(fn () => app(ReplyInConversation::class)($conversation, $this->admin, 'Thank you'))->toThrow(ChannelNotConnected::class);
    expect(MailMessage::count())->toBe(0)->and($conversation->thread()[0]['kind'])->toBe('comment');

    Livewire::actingAs($this->admin)->test(ManageConversations::class)->assertTableActionDisabled('reply', $conversation);
});

it('keeps the inbox for admins only', function () {
    $host = User::factory()->create();
    $host->assignRole('host');

    $this->actingAs($host)->get('/admin/conversations')->assertForbidden();
});

it('has a refresh button in the inbox and opens a conversation in its own scrolling box', function () {
    $conversation = Conversation::create(['channel' => 'facebook', 'contact_key' => 'dm:1', 'contact_name' => 'Ana', 'last_message_at' => now()]);

    Livewire::actingAs($this->admin)->test(ManageConversations::class)
        ->assertActionExists('refresh')->callAction('refresh')->assertOk()
        ->mountTableAction('open', $conversation)->assertOk();
    expect(view('filament.conversation', ['conversation' => $conversation, 'thread' => $conversation->thread(), 'draft' => null])->render())->toContain('data-thread', 'wire:click="$refresh"');
    Livewire::actingAs($this->admin)->test(ManageAgentDrafts::class)->assertActionExists('refresh')->callAction('refresh')->assertOk();
});

it('shows the latest messages of a long chat, oldest of them first', function () {
    $conversation = Conversation::create(['channel' => 'instagram', 'contact_key' => 'dm:2', 'last_message_at' => now()]);
    foreach (range(1, 60) as $i) {
        $conversation->channelMessages()->create(['direction' => 'in', 'kind' => 'message', 'body' => "m{$i}", 'sent_at' => now()->subMinutes(61 - $i)]);
    }

    $bodies = collect($conversation->thread())->pluck('body');
    expect($bodies)->toHaveCount(50)->and($bodies->first())->toBe('m11')->and($bodies->last())->toBe('m60');
});
