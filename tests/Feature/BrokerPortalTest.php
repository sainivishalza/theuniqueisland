<?php

use App\Actions\Agent\SendDraft;
use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\Hosts\Pages\ListHosts;
use App\Filament\Resources\MailMessages\Pages\ManageMailMessages;
use App\Models\AgentDraft;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $user = User::factory()->create(['name' => 'Jane Broker', 'email' => 'jane@example.test']);
    $this->broker = Host::factory()->create(['user_id' => $user->id, 'display_name' => 'Jane Islands', 'is_broker' => true]);
    $this->island = Island::factory()->create(['host_id' => $this->broker->id, 'status' => 'live']);
    $this->links = fn (string $name = 'broker.page') => app(BrokerMail::class)->link($this->broker, $name);
});

it('shows the private page only through the signed link, and opening it changes nothing', function () {
    $this->get('/broker/'.$this->broker->id)->assertForbidden();
    $this->get(($this->links)())->assertOk()->assertSee('Jane Islands')->assertSee('noindex');
    expect($this->broker->fresh()->permission_status)->toBe('not_contacted')->and($this->island->fresh()->status)->toBe('live');
});

it('records yes, and hides the islands on no', function () {
    $this->post(($this->links)('broker.answer'), ['answer' => 'yes'])->assertRedirect();
    expect($this->broker->fresh()->permission_status)->toBe('agreed')->and($this->island->fresh()->status)->toBe('live');

    $this->post(($this->links)('broker.answer'), ['answer' => 'no'])->assertRedirect();
    expect($this->broker->fresh()->permission_status)->toBe('refused')->and($this->island->fresh()->status)->toBe('paused')->and(MailMessage::where('direction', 'in')->count())->toBe(2);
    $this->post('/broker/'.$this->broker->id.'/answer', ['answer' => 'yes'])->assertForbidden();
});

it('takes a changed price as a note, not as a change to the listing', function () {
    $price = $this->island->sale_price;
    $this->post(($this->links)('broker.confirm'), ['changes' => 'Price is now 10'])->assertRedirect();
    expect($this->broker->fresh()->availability_confirmed_at)->not->toBeNull()->and($this->island->fresh()->sale_price)->toEqual($price)->and(MailMessage::sole()->body)->toBe('Price is now 10');
});

it('accepts the agreement once, with the figures the admin set, and makes a PDF', function () {
    $this->post(($this->links)('broker.accept'), ['name' => 'Jane', 'agree' => '1'])->assertForbidden();
    Livewire::actingAs($this->admin)->test(ListHosts::class)->callTableAction('commission', $this->broker, ['commission_percent' => 5, 'rent_commission_percent' => 12])->assertHasNoTableActionErrors();
    auth()->logout();

    $this->get(($this->links)())->assertSee('pays 5 % of the sale price')->assertSee('pays 12 %');
    $this->post(($this->links)('broker.accept'), ['name' => 'Jane Broker', 'agree' => '1'])->assertRedirect();
    expect($this->broker->fresh()->agreement_accepted_name)->toBe('Jane Broker');
    $this->post(($this->links)('broker.accept'), ['name' => 'Again', 'agree' => '1'])->assertForbidden();
    expect($this->get(($this->links)('broker.pdf'))->assertOk()->getContent())->toStartWith('%PDF');
});

it('emails chosen brokers a template with their own link, then drafts one reminder for a person to send', function () {
    Livewire::actingAs($this->admin)->test(ListHosts::class)->callTableBulkAction('email', [$this->broker], ['template' => 0]);
    expect(MailMessage::sole()->body)->toContain('/broker/'.$this->broker->id.'?expires=')->and($this->broker->fresh()->permission_status)->toBe('sent');

    $this->artisan('brokers:chase')->assertSuccessful();
    expect(AgentDraft::count())->toBe(0);
    $this->travel(8)->days();
    $this->artisan('brokers:chase');
    $this->artisan('brokers:chase');

    // Outreach never goes out on its own: the reminder waits in Admin, AI agent.
    $reminder = AgentDraft::sole();
    expect(MailMessage::count())->toBe(1)->and($reminder->source_type)->toBe('followup')->and($reminder->body)->toContain('/broker/'.$this->broker->id);
    app(SendDraft::class)($reminder, $this->admin, $reminder->subject, $reminder->body);
    expect(MailMessage::count())->toBe(2)->and($this->broker->fresh()->followed_up_at)->not->toBeNull();
});

it('asks brokers who agreed once a month whether the islands are still available', function () {
    $this->broker->update(['permission_status' => 'agreed', 'permission_at' => now()->subDays(31)]);
    $this->artisan('brokers:chase');
    $this->artisan('brokers:chase');
    expect(MailMessage::where('subject', 'Are your islands still available?')->count())->toBe(1);
});

it('sends an attachment and keeps it for download', function () {
    Storage::fake('local');
    Livewire::actingAs($this->admin)->test(ManageMailMessages::class)
        ->callAction('write', ['to' => 'jane@example.test', 'subject' => 'Map', 'body' => 'Attached', 'files' => [UploadedFile::fake()->create('map.pdf', 20, 'application/pdf')]])
        ->assertHasNoActionErrors();
    $file = MailMessage::sole()->attachments[0];
    expect($file['name'])->toBe('map.pdf');
    Storage::disk('local')->assertExists($file['path']);
    expect(Mail::mailer('array')->getSymfonyTransport()->messages()->first()->getOriginalMessage()->getAttachments())->toHaveCount(1);
});

it("shows the private page in the broker's language", function () {
    $this->broker->update(['language' => 'es']);
    $this->get(($this->links)())->assertOk()->assertSee('¿Podemos mantener estos anuncios?')->assertDontSee('May we keep these listings?');
});
