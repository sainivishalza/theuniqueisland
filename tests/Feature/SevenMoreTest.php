<?php

use App\Actions\Mail\BrokerMail;
use App\Filament\Resources\NewsletterCampaigns\Pages\ListNewsletterCampaigns;
use App\Models\Host;
use App\Models\Island;
use App\Models\NewsletterCampaign;
use App\Models\Page;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\MailText;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array', 'mail.from.address' => 'info@example.test']);
});

it('builds a WhatsApp reply only when the number has a country code', function () {
    $island = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Wave Cay']]);
    $message = fn (string $phone) => app(BrokerMail::class)->receive(uniqid('<').'@x>', 'info@example.test', 'Site', 'New buy enquiry: Wave Cay', "From: Ana ana@example.test ({$phone})", now());
    $with = app(BrokerMail::class)->receive('<a@x>', 'info@example.test', 'Site', 'New buy enquiry: Wave Cay', 'From: Ana (ana@example.test, +63 917 123 4567)', now());
    expect(MailText::whatsapp($with))->toStartWith('https://wa.me/639171234567?text=')->toContain(rawurlencode(route('islands.show', $island->slug)));
    $without = app(BrokerMail::class)->receive('<b@x>', 'info@example.test', 'Site', 'New buy enquiry', 'From: Ana (ana@example.test, 0917 123)', now());
    expect(MailText::whatsapp($without))->toBeNull();
});

it('shows the island of the week, and drafts a newsletter without sending it', function () {
    $island = Island::factory()->create(['status' => 'live', 'published_at' => now(), 'title' => ['en' => 'Week Cay'], 'country_code' => 'PH']);
    app(SiteSettings::class)->fill(['island_of_week' => $island->id])->save();
    $this->get('/')->assertOk()->assertSee('Island of the week')->assertSee('Week Cay');

    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    Livewire::actingAs($admin)->test(ListNewsletterCampaigns::class)->callAction('draft');
    $campaign = NewsletterCampaign::sole();
    expect($campaign->sent_at)->toBeNull()->and($campaign->body)->toContain('Week Cay');
});

it('lists on a country page only owners and brokers who agreed', function () {
    $agreed = Host::factory()->create(['status' => 'approved', 'is_broker' => true, 'permission_status' => 'agreed', 'display_name' => 'Yes Brokers']);
    $silent = Host::factory()->create(['status' => 'approved', 'is_broker' => true, 'permission_status' => 'sent', 'display_name' => 'Silent Brokers']);
    foreach ([$agreed, $silent] as $host) {
        Island::factory()->create(['host_id' => $host->id, 'status' => 'live', 'country_code' => 'PH']);
    }
    $this->get('/countries/ph')->assertOk()->assertSee('Yes Brokers')->assertDontSee('Silent Brokers');
});

it('reports broken links and thin listings by email', function () {
    Http::fake(['https://dead.example/*' => Http::response('', 404), '*' => Http::response('', 200)]);
    Page::create(['slug' => 'g', 'kind' => 'guide', 'is_published' => true, 'title' => ['en' => 'G'], 'blocks' => [['type' => 'text', 'data' => ['text' => 'See [x](https://dead.example/a) and [y](https://fine.example/b).']]]]);
    Island::factory()->create(['status' => 'live', 'lat' => null]);
    Island::factory()->create(['status' => 'live', 'sale_price' => null, 'rent_price_night' => null]);
    $this->artisan('links:check')->expectsOutput('1 broken link(s), 2 incomplete listing(s).')->assertSuccessful();
});
