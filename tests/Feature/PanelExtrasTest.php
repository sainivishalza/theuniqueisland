<?php

use App\Filament\Pages\ManagePanels;
use App\Models\Host;
use App\Models\Island;
use App\Models\Provider;
use App\Models\User;
use App\Models\WantedPost;
use App\Settings\PanelSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    $this->buyer = User::factory()->create(['email' => 'mia@example.test']);
    $this->island = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Moon Island'], 'country_code' => 'BZ', 'listing_type' => 'sale']);
});

it('shows a buyer their island wanted posts, which they can close', function () {
    $mine = WantedPost::create(['name' => 'Mia', 'email' => 'Mia@example.test', 'listing_type' => 'sale', 'currency' => 'USD', 'description' => 'A small private island in Belize with a dock and fresh water.', 'status' => 'approved']);
    $mine->forceFill(['replies_count' => 2])->save();
    $other = WantedPost::create(['name' => 'Bo', 'email' => 'bo@example.test', 'listing_type' => 'sale', 'currency' => 'USD', 'description' => 'Someone else looking for an island in Fiji for a family home.', 'status' => 'approved']);

    $this->actingAs($this->buyer)->get('/account')->assertOk()->assertSee('A small private island in Belize')->assertSee('2 replies')->assertDontSee('Someone else looking');

    $this->post(route('account.wanted.close', $mine->id))->assertRedirect();
    $this->post(route('account.wanted.close', $other->id))->assertNotFound();
    expect($mine->fresh()->status)->toBe('closed')->and($other->fresh()->status)->toBe('approved')
        ->and(WantedPost::onBoard()->pluck('id')->all())->toBe([$other->id]);

    $s = app(PanelSettings::class);
    $s->buyer_wanted_posts = false;
    $s->save();
    $this->get('/account')->assertOk()->assertDontSee('A small private island in Belize');
});

it('tells a host how many buyers on the board look for islands like theirs', function () {
    $user = User::factory()->create();
    $user->assignRole('host');
    $host = Host::factory()->create(['user_id' => $user->id, 'status' => 'approved']);
    Island::factory()->create(['host_id' => $host->id, 'status' => 'live', 'country_code' => 'BZ', 'listing_type' => 'sale']);
    WantedPost::create(['name' => 'A', 'email' => 'a@example.test', 'listing_type' => 'sale', 'country_code' => 'BZ', 'currency' => 'USD', 'description' => 'Looking for a private island in Belize for a quiet family home.', 'status' => 'approved']);
    WantedPost::create(['name' => 'B', 'email' => 'b@example.test', 'listing_type' => 'sale', 'currency' => 'USD', 'description' => 'Any country is fine for me, a small island with a beach please.', 'status' => 'approved']);
    WantedPost::create(['name' => 'C', 'email' => 'c@example.test', 'listing_type' => 'rent', 'country_code' => 'BZ', 'currency' => 'USD', 'description' => 'Renting a week in Belize for a birthday with twelve friends.', 'status' => 'approved']);

    $this->actingAs($user)->get('/host')->assertOk()->assertSee('Buyers looking for islands like yours')->assertSee('2 buyers on the island wanted board');
});

it('lets a partner firm keep its services, countries and languages up to date', function () {
    $user = User::factory()->create();
    $user->assignRole('partner');
    $firm = Provider::create(['kind' => 'lawyer', 'name' => 'Reyes Law', 'country_code' => 'PH', 'contact' => 'office@reyes.test', 'is_published' => true, 'consented_on' => today(), 'user_id' => $user->id]);

    $this->actingAs($user)->get('/partner')->assertOk()->assertSee('Your directory listing');
    $this->post(route('partner.profile'), ['services' => ['property', 'immigration'], 'countries_served' => ['PH', 'CA'], 'languages' => 'English, Tagalog'])->assertRedirect();
    expect($firm->fresh()->services)->toBe(['property', 'immigration'])->and($firm->fresh()->countries_served)->toBe(['PH', 'CA'])
        ->and($firm->fresh()->languages)->toBe('English, Tagalog')->and($firm->fresh()->is_published)->toBeTrue();
    $this->post(route('partner.profile'), ['services' => ['hacking']])->assertSessionHasErrors('services.0');

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);
    Livewire::test(ManagePanels::class)->assertOk()->set('data.partner_profile_edit', false)->call('save')->assertHasNoErrors();
    $this->actingAs($user)->post(route('partner.profile'), ['languages' => 'x'])->assertNotFound();
});
