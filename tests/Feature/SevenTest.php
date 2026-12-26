<?php

use App\Actions\Account\Impersonate;
use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\MailMessages\Pages\ManageMailMessages;
use App\Filament\Widgets\BrokerLeaderboard;
use App\Models\Host;
use App\Models\User;
use App\Support\MailText;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array', 'mail.from.address' => 'info@example.test']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->user = User::factory()->create(['name' => 'Jane']);
    $this->user->assignRole('host');
    $this->broker = Host::factory()->create(['user_id' => $this->user->id, 'status' => 'approved', 'is_broker' => true, 'display_name' => 'Jane Islands']);
});

it('lets staff look at a broker area, change nothing, and come back', function () {
    $this->actingAs($this->admin);
    app(Impersonate::class)->start($this->admin, $this->user);
    expect(auth()->id())->toBe($this->user->id);
    $this->get('/host')->assertOk()->assertSee('Viewing as Jane');
    $this->post('/host/photo')->assertForbidden();
    $this->post('/impersonate/stop')->assertRedirect('/admin/hosts');
    expect(auth()->id())->toBe($this->admin->id);
});

it('never lets staff view another staff account', function () {
    $other = User::factory()->create();
    $other->assignRole('admin');
    expect(fn () => app(Impersonate::class)->start($this->admin, $other))->toThrow(HttpException::class);
});

it('threads messages with one person and keeps a junk sender in junk', function () {
    $mail = app(BrokerMail::class);
    $first = $mail->receive('<1@x>', 'sam@example.test', 'Sam', 'Hello', 'First', now()->subHour());
    $second = $mail->receive('<2@x>', 'sam@example.test', 'Sam', 'Re: Hello', 'Second', now());
    expect(MailText::thread($second)->pluck('id')->all())->toBe([$first->id, $second->id]);

    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->callTableAction('junk', $second)->assertCanNotSeeTableRecords([$first, $second]);
    expect($mail->receive('<3@x>', 'sam@example.test', 'Sam', 'More', 'Third', now())->is_spam)->toBeTrue();
});

it('adds a quick reply above the signature', function () {
    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->mountAction('write')
        ->fillForm(['body' => "Hello,\n\nKind regards\nAdmin"])->fillForm(['snippet' => 0])
        ->assertSchemaStateSet(fn (array $state) => expect($state['body'])->toContain('still available')->toEndWith("Kind regards\nAdmin") ? [] : []);
});

it('shows the broker leaderboard', function () {
    Livewire::actingAs($this->admin)->test(BrokerLeaderboard::class)->assertCanSeeTableRecords([$this->broker])->assertSee('Jane Islands');
});
