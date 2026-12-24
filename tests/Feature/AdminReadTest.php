<?php

use App\Filament\Resources\CallbackRequests\Pages\ListCallbackRequests;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\IslandQuestions\Pages\ListIslandQuestions;
use App\Filament\Resources\PlanRequests\Pages\ListPlanRequests;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\WantedPosts\Pages\ManageWantedPosts;
use App\Models\CallbackRequest;
use App\Models\Conversation;
use App\Models\MailMessage;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

it('opens a call-back request and shows the whole message', function () {
    $message = str_repeat('A long message that must not be cut. ', 20).'THE END';
    $request = CallbackRequest::create(['name' => 'Ana', 'email' => 'ana@example.test', 'phone' => '+10000000000', 'topic' => 'buying', 'message' => $message, 'status' => 'new']);

    Livewire::actingAs($this->admin)->test(ListCallbackRequests::class)->mountTableAction('read', $request)->assertOk();
    expect(view('filament.read', ['details' => ['Message' => $message]])->render())->toContain('THE END');
});

it('still shows every list that has the read view', function (string $page) {
    Livewire::actingAs($this->admin)->test($page)->assertOk();
})->with([ListEnquiries::class, ListIslandQuestions::class, ListPlanRequests::class, ListReviews::class, ManageWantedPosts::class]);

it('emails a reply from the call-back list and keeps a copy', function () {
    $request = CallbackRequest::create(['name' => 'Ana', 'email' => 'ana@example.test', 'phone' => '+10000000000', 'topic' => 'buying', 'status' => 'new']);
    $list = Livewire::actingAs($this->admin)->test(ListCallbackRequests::class);

    $list->callTableAction('reply', $request, data: ['subject' => 'Hello', 'body' => 'x [write your reply here]', 'done' => true])->assertHasTableActionErrors(['body']);
    expect(MailMessage::count())->toBe(0);

    $list = Livewire::test(ListCallbackRequests::class);
    $list->callTableAction('reply', $request, data: ['subject' => 'Hello', 'body' => 'We can talk on Monday.', 'done' => true])->assertHasNoTableActionErrors();
    expect(MailMessage::where('direction', 'out')->where('email', 'ana@example.test')->count())->toBe(1)
        ->and($request->fresh()->status)->toBe('done');
});

it('keeps spam call-backs out of the list until asked for', function () {
    $request = CallbackRequest::create(['name' => 'Sales', 'email' => 'sales@example.test', 'phone' => '+10000000001', 'topic' => 'other', 'status' => 'new']);

    Livewire::actingAs($this->admin)->test(ListCallbackRequests::class)->callTableAction('spam', $request)->assertCanNotSeeTableRecords([$request]);
    expect($request->fresh()->status)->toBe('spam');
    Livewire::test(ListCallbackRequests::class)->filterTable('status', 'spam')->assertCanSeeTableRecords([$request]);
});

it('never shows a channel code as a name', function () {
    $chat = new Conversation(['channel' => 'instagram', 'contact_key' => 'dm:12345']);

    expect($chat->handle())->toBeNull()->and($chat->label())->toBe('Unknown person');
});
