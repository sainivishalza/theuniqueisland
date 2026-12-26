<?php

use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\MailMessages\Pages\ManageMailMessages;
use App\Models\Conversation;
use App\Models\MailMessage;
use App\Models\User;
use App\Notifications\BuyerNote;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    config(['mail.default' => 'array', 'mail.from.address' => 'info@example.test']);
    $this->mail = app(BrokerMail::class);
});

it('shows one chat per person and subject, oldest first, junk too', function () {
    $invite = $this->mail->send('ryan@lawyer.test', 'Our invitation', 'Would you like to join?');
    $invite->update(['sent_at' => now()->subDays(3)]);
    $junked = $this->mail->receive('<1@x>', 'ryan@lawyer.test', 'Ryan Wrobel', 'RE: Our invitation', 'Yes', now()->subDays(2));
    $junked->update(['is_spam' => true]);
    $latest = $this->mail->receive('<2@x>', 'Ryan@Lawyer.test', 'Ryan Wrobel', 'Automatic reply: Re: Our invitation', 'What is the fee?', now()->subHour());
    $latest->update(['is_spam' => false]);
    $other = $this->mail->receive('<3@x>', 'sam@example.test', 'Sam', 'Our invitation', 'Hi', now());
    $second = $this->mail->receive('<4@x>', 'ryan@lawyer.test', 'Ryan Wrobel', 'Another matter', 'Separate chat', now()->subMinutes(5));
    $second->update(['is_spam' => false]); // a sender once marked junk arrives as junk

    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)
        ->assertCanSeeTableRecords([$latest, $other, $second])->assertCanNotSeeTableRecords([$invite, $junked])
        ->searchTable('Another matter')->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$latest, $other])
        ->searchTable('')->mountTableAction('open', $latest)
        ->assertSeeInOrder(['Would you like to join?', 'Junk', 'Yes', 'What is the fee?'])->assertDontSee('Separate chat');

    expect(MailMessage::where('person', 'ryan@lawyer.test')->where('topic', 'our invitation')->whereNull('read_at')->count())->toBe(0)->and($other->fresh()->read_at)->toBeNull();
});

it('keeps an enquiry notice in the chat of the person who enquired', function () {
    $notice = $this->mail->receive('<n@x>', 'info@example.test', 'Site', 'Your enquiry', '**From:** Sam Buyer (sam@example.test, +639171234567)', now()->subHour());
    $reply = $this->mail->send('sam@example.test', 'Your enquiry', 'Thank you');

    expect($notice->person)->toBe('sam@example.test');
    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->assertCanSeeTableRecords([$reply])->assertCanNotSeeTableRecords([$notice]);
});

it('files automatic mail in the chat its reply arrives in, without private links', function () {
    Notification::route('mail', 'buyer@example.test')->notify(new BuyerNote('buyer@example.test', 'Update on your island', 'Hello Bo', ['The papers arrived.']));

    $auto = MailMessage::sole();
    expect($auto->auto)->toBeTrue()->and($auto->direction)->toBe('out')->and($auto->person)->toBe('buyer@example.test')
        ->and($auto->body)->toContain('The papers arrived.')->toContain('[private link]')->not->toContain('signature=')
        ->and(Conversation::count())->toBe(0);
    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->assertCanNotSeeTableRecords([$auto])
        ->filterTable('source', 'auto')->assertCanSeeTableRecords([$auto]);

    $reply = $this->mail->receive('<r@x>', 'buyer@example.test', 'Bo', 'Re: Update on your island', 'Thank you', now()->addMinute());
    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)->assertCanSeeTableRecords([$reply])
        ->mountTableAction('open', $reply)->assertSeeInOrder(['Sent automatically', 'The papers arrived.', 'Thank you']);
});

it('keeps sign-in mail and our own notices out', function () {
    User::factory()->create(['email' => 'who@example.test'])->notify(new ResetPassword('secret-token'));
    Notification::route('mail', 'info@example.test')->notify(new BuyerNote('info@example.test', 'Ours', 'Hello', ['x']));

    expect(MailMessage::count())->toBe(0);
});
