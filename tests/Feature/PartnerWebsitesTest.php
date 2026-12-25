<?php

use App\Filament\Resources\ApiKeys\Pages\ListApiKeys;
use App\Models\ApiKey;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\User;
use App\Notifications\PartnerSiteApplied;
use App\Notifications\PartnerSiteApproved;
use App\Settings\PanelSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    $this->island = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Moon Island'], 'country_code' => 'BZ', 'listing_type' => 'sale']);
    Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Fiji Pearl'], 'country_code' => 'FJ', 'listing_type' => 'rent']);
});

it('takes an application, and the owner approves it and emails the one line to paste', function () {
    Notification::fake();
    $this->get('/partners')->assertOk()->assertSee('Show our islands on your website');
    $this->post('/partners', ['site_name' => 'Island Dreams', 'website' => 'https://islanddreams.example', 'contact_name' => 'Ravi', 'contact_email' => 'Ravi@IslandDreams.example',
        'about' => 'A travel blog about islands with 40,000 readers a month.'])->assertRedirect()->assertSessionHasNoErrors();

    $partner = ApiKey::sole();
    expect($partner->status)->toBe('pending')->and($partner->is_active)->toBeFalse()->and($partner->partner_code)->toStartWith('island-dreams-');
    Notification::assertSentTo($this->admin, PartnerSiteApplied::class);
    $this->get(route('partners.widget', $partner->partner_code))->assertNotFound();

    $this->actingAs($this->admin);
    Livewire::test(ListApiKeys::class)->assertOk()->assertSee('Island Dreams')->callTableAction('approve', $partner);
    expect($partner->fresh()->status)->toBe('active')->and($partner->fresh()->is_active)->toBeTrue();
    Notification::assertSentTo(new AnonymousNotifiable, PartnerSiteApproved::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'ravi@islanddreams.example'
        && str_contains(PartnerSiteApproved::embedCode($partner), '/embed/partner/'.$partner->partner_code));
});

it('shows our islands in the partner widget, framed anywhere, and marks the buyers it sends', function () {
    [, $cols] = ApiKey::generate();
    $partner = ApiKey::create($cols + ['name' => 'Island Dreams', 'status' => 'active', 'is_active' => true]);

    $page = $this->get(route('partners.widget', $partner->partner_code))->assertOk()->assertSee('Moon Island')->assertSee('Fiji Pearl')
        ->assertSee('?ref='.$partner->ref(), false);
    expect($page->headers->get('X-Frame-Options'))->toBeNull()->and($partner->fresh()->widget_views)->toBe(1);
    $this->get(route('partners.widget', $partner->partner_code).'?type=rent')->assertSee('Fiji Pearl')->assertDontSee('Moon Island');

    $this->get(route('islands.show', $this->island->slug).'?ref='.$partner->ref())->assertOk();
    $this->post(route('enquiries.store', $this->island->slug), ['name' => 'Mia', 'email' => 'mia@example.test', 'message' => 'Is Moon Island still for sale? I would like to visit in March.', 'type' => 'buy']);
    expect(Enquiry::where('ref', $partner->ref())->count())->toBe(1);

    $s = app(PanelSettings::class);
    $s->partner_sites = false;
    $s->save();
    $this->get(route('partners.widget', $partner->partner_code))->assertNotFound();
    $this->get('/partners')->assertNotFound();
});

it('marks an enquiry sent through a partner API key as that partner\'s', function () {
    [$plain, $cols] = ApiKey::generate();
    $partner = ApiKey::create($cols + ['name' => 'Island App', 'status' => 'active', 'is_active' => true]);

    $this->withHeader('X-API-Key', $plain)->postJson('/api/v1/islands/'.$this->island->slug.'/enquiries', ['name' => 'Bo', 'email' => 'bo@example.test', 'message' => 'Please send me the full details and the documents for this island.', 'type' => 'buy'])
        ->assertCreated();
    expect(Enquiry::sole()->ref)->toBe($partner->ref());
});
