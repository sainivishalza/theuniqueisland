<?php

use App\Actions\Agent\HandOff;
use App\Filament\Resources\Tasks\Pages\ManageTasks;
use App\Models\AgentDraft;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps one open task for each person and says who and why', function () {
    Notification::fake();
    $chat = Conversation::record('instagram', 'u1', 'ana_islands', 'hi', now(), true);
    foreach ([1 => 'First reason', 2 => 'Second reason'] as $id => $reason) {
        app(HandOff::class)(AgentDraft::create(['source_type' => 'instagram', 'source_id' => $id, 'conversation_id' => $chat->id, 'status' => 'handed_off', 'handoff_reason' => $reason]));
    }

    expect(Task::count())->toBe(1);
    $task = Task::first();
    expect($task->title)->toBe('Reply to ana_islands')->and($task->note)->toBe('Second reason')->and($task->conversation_id)->toBe($chat->id);

    $this->seed(RolesSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    Livewire::actingAs($admin)->test(ManageTasks::class)->assertCanSeeTableRecords([$task])->assertSee('Instagram')->assertSee('Today');

    $task->update(['done_at' => now()]);
    Livewire::test(ManageTasks::class)->assertCanNotSeeTableRecords([$task]);
});

it('opens the buttons inside the task menu', function () {
    $this->seed(RolesSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $task = Task::create(['title' => 'Call Ana', 'due_on' => today()]);

    Livewire::actingAs($admin)->test(ManageTasks::class)->mountTableAction('edit', $task)->assertOk();
    Livewire::test(ManageTasks::class)->mountTableAction('read', $task)->assertOk();
});
