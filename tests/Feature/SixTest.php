<?php

use App\Actions\Mail\BrokerMail;
use App\Exports\Lists;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\PriceProposals\Pages\ManagePriceProposals;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\PriceProposal;
use App\Models\User;
use App\Support\BuyerRecord;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array']);
    Storage::fake('local');
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->broker = Host::factory()->create(['is_broker' => true]);
    $this->island = Island::factory()->create(['host_id' => $this->broker->id, 'status' => 'live', 'sale_price' => 100000, 'sale_currency' => 'USD', 'title' => ['en' => 'Price Cay']]);
});

it('changes a price only after staff approve it, and only for the broker own island', function () {
    $mail = app(BrokerMail::class);
    $this->post($mail->link($this->broker, 'broker.price'), ['island' => $this->island->id, 'price' => 90000])->assertRedirect();
    expect((float) $this->island->fresh()->sale_price)->toBe(100000.0);
    $other = Island::factory()->create();
    $this->post($mail->link($this->broker, 'broker.price'), ['island' => $other->id, 'price' => 5])->assertNotFound();

    Livewire::actingAs($this->admin)->test(ManagePriceProposals::class)->callTableAction('approve', PriceProposal::sole());
    expect((float) $this->island->fresh()->sale_price)->toBe(90000.0);
});

it('emails a brochure from the island list and shows completeness', function () {
    Livewire::actingAs($this->admin)->test(ListIslands::class)->assertSee('%')->callTableAction('brochure', $this->island, ['to' => 'sam@example.test', 'note' => 'Here it is'])->assertHasNoTableActionErrors();
    $sent = MailMessage::sole();
    expect($sent->attachments[0]['name'])->toBe('price-cay.pdf')->and(Storage::disk('local')->get($sent->attachments[0]['path']))->toStartWith('%PDF');
});

it('sends a scheduled email only when it is due', function () {
    $mail = app(BrokerMail::class);
    $mail->schedule('sam@example.test', 'Later', 'Hello', now()->addHour());
    expect($mail->sendDue())->toBe(0);
    $this->travel(2)->hours();
    expect($mail->sendDue())->toBe(1)->and($mail->sendDue())->toBe(0)->and(MailMessage::sole()->direction)->toBe('out')->and(Mail::mailer('array')->getSymfonyTransport()->messages())->toHaveCount(1);
});

it('gathers a buyer record and builds the spreadsheets', function () {
    app(BrokerMail::class)->receive('<a@x>', 'Sam@Example.test', 'Sam', 'Hi', 'Hello', now());
    expect(BuyerRecord::for('sam@example.test')['mail'])->toHaveCount(1)->and(Lists::brokers()->array())->toHaveCount(1)->and(Lists::deals()->array())->toBe([]);
});
