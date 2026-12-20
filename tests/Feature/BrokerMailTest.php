<?php

use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\Hosts\Pages\ListHosts;
use App\Filament\Resources\MailMessages\Pages\ManageMailMessages;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\User;
use App\Support\MailText;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
});

it('files mail under the broker who sent it, once, and keeps it as plain text', function () {
    $user = User::factory()->create(['email' => 'agent@example.test']);
    $broker = Host::factory()->create(['user_id' => $user->id, 'is_broker' => true]);
    $mail = app(BrokerMail::class);

    $first = $mail->receive('<a@x>', 'Agent@Example.test', 'Agent', 'Yes, we agree', '<script>alert(1)</script> agreed', now());
    expect($first->host_id)->toBe($broker->id)->and($mail->receive('<a@x>', 'agent@example.test', 'Agent', 'Yes', 'again', now()))->toBeNull()->and(MailMessage::count())->toBe(1);

    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->assertCanSeeTableRecords([$first])->mountTableAction('open', $first)->assertDontSee('<script>alert(1)</script>', false);
    expect($first->fresh()->read_at)->not->toBeNull();
});

it('writes to a broker from the admin with their islands listed, and records it', function () {
    config(['mail.default' => 'array']);
    $user = User::factory()->create(['email' => 'agent@example.test']);
    $broker = Host::factory()->create(['user_id' => $user->id, 'is_broker' => true]);
    Island::factory()->create(['host_id' => $broker->id, 'status' => 'live', 'title' => ['en' => 'Broker Cay']]);

    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)
        ->callAction('write', ['to' => 'agent@example.test', 'subject' => 'Your listing', 'body' => 'Hello', 'with_islands' => true])
        ->assertHasNoActionErrors();

    $sent = MailMessage::sole();
    expect($sent->direction)->toBe('out')->and($sent->host_id)->toBe($broker->id)->and($sent->body)->toContain('Broker Cay');
    expect(Mail::mailer('array')->getSymfonyTransport()->messages())->toHaveCount(1);
});

it('adds a broker without them signing up, and keeps the mail screen for admins', function () {
    Livewire::actingAs($this->admin)->test(ListHosts::class)->callAction('addBroker', ['name' => 'Jane', 'email' => 'jane@example.test', 'company' => 'Jane Islands'])->assertHasNoActionErrors();
    expect(Host::where('is_broker', true)->sole()->display_name)->toBe('Jane Islands');

    $other = User::factory()->create();
    $other->assignRole('host');
    $this->actingAs($other)->get('/admin/mail-messages')->assertForbidden();
});

it('does nothing when no mailbox password is set', function () {
    config(['mail.mailers.smtp.password' => null]);
    $this->artisan('mail:fetch')->assertSuccessful();
});

it('offers ready templates, fills in the names and refuses a blank left open', function () {
    config(['mail.default' => 'array']);
    $user = User::factory()->create(['name' => 'Jane Broker', 'email' => 'jane@example.test']);
    Host::factory()->create(['user_id' => $user->id, 'display_name' => 'Jane Islands', 'is_broker' => true]);

    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->mountAction('write')->fillForm(['template' => 3, 'to' => 'jane@example.test'])
        ->callMountedAction()->assertHasFormErrors(['body']);
    expect(MailMessage::count())->toBe(0);

    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->mountAction('write')->fillForm(['template' => 1, 'to' => 'jane@example.test'])
        ->callMountedAction()->assertHasNoFormErrors();
    expect(MailMessage::sole()->body)->toContain('Hello Jane Broker')->toContain('Jane Islands')->toContain($this->admin->name)->not->toContain('{');
});

it('shows a message tidily and prepares a reply with the island link, to the person who enquired', function () {
    config(['mail.from.address' => 'info@example.test']);
    $island = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Boogee Boogee Island']]);
    $message = app(BrokerMail::class)->receive('<e@x>', 'info@example.test', 'Site', 'New buy enquiry: Boogee Boogee Island', "The Unique Island: https://example.test\n\n# New buy enquiry\n\n\n\n**From:** Sam Buyer (sam@example.test)\n\n<b>I want it</b>\n\n© 2026 The Unique Island. All rights reserved.", now());

    $reply = MailText::reply($message, 'Vishal');
    expect($reply['to'])->toBe('sam@example.test')->and($reply['body'])->toContain('Hello Sam Buyer,')->toContain(route('islands.show', $island->slug))->and($reply['subject'])->toBe('Your enquiry: Boogee Boogee Island');
    expect(MailText::html($message->body))->toContain('&lt;b&gt;')->not->toContain('All rights reserved')->not->toContain('**');

    expect(view('filament.mail-message', ['message' => $message])->render())->toContain('View listing')->toContain('sam@example.test')->not->toContain('<b>I want it');
});
