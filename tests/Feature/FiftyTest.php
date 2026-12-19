<?php

use App\Models\CallbackRequest;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\Page;
use App\Models\Provider;
use App\Models\User;
use App\Notifications\EnquiryFollowUp;
use App\Notifications\PostStayCheckIn;
use App\Notifications\ReviewInvitation;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('keeps the directory hidden until a real entry is published', function () {
    $this->get(route('directory'))->assertNotFound();
    $entry = Provider::create(['kind' => 'lawyer', 'name' => 'Test Counsel', 'contact' => 'counsel@example.test', 'consented_on' => now()->toDateString()]);
    $this->get(route('directory'))->assertNotFound();

    $entry->update(['is_published' => true]);
    $this->get(route('directory'))->assertOk()->assertSee('Test Counsel')->assertSee('check their licence yourself');
});

it('accepts consultation, walkthrough and trip requests', function () {
    foreach (['consultation', 'walkthrough', 'trip'] as $topic) {
        $this->post(route('callback.store'), ['name' => 'Ann', 'email' => 'ann@example.test', 'phone' => '+63 900 000 0000', 'topic' => $topic])->assertSessionHasNoErrors();
    }

    expect(CallbackRequest::count())->toBe(3);
});

it('reports only what the host stated about access and links public sources without scoring', function () {
    $island = Island::factory()->create(['status' => 'live', 'lat' => 10, 'lng' => 120, 'climate' => null, 'boat_access' => 'By boat from the pier']);

    $this->get(route('islands.access', $island->slug))->assertOk()->assertSee('By boat from the pier')->assertSee('Not stated')->assertSee('We have not checked it');
    $this->get(route('islands.show', $island->slug))->assertSee('thinkhazard.org', false)->assertSee('no risk score of our own');
});

it('shows stories only when published and market figures only from enough real listings', function () {
    $this->get(route('stories.index'))->assertOk()->assertSee('No stories yet');
    Page::create(['slug' => 'story-a', 'title' => ['en' => 'Our first year'], 'kind' => 'story', 'is_published' => false, 'blocks' => []]);
    $this->get(route('stories.show', 'story-a'))->assertNotFound();

    Island::factory()->count(5)->create(['status' => 'live', 'is_demo' => true, 'country_code' => 'PH', 'sale_price' => 100000, 'sale_currency' => 'USD', 'area_ha' => 10]);
    $this->get(route('market'))->assertSee('Not enough real listings');

    Island::factory()->count(5)->create(['status' => 'live', 'is_demo' => false, 'country_code' => 'PH', 'sale_price' => 100000, 'sale_currency' => 'USD', 'area_ha' => 10]);
    app(PageCache::class)::flush();
    $this->get(route('market').'?x=1')->assertSee('USD 10,000');
});

it('lets only admins open the directory screen', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->actingAs($admin)->get('/admin/providers')->assertOk();

    $guest = User::factory()->create();
    $this->actingAs($guest)->get('/admin/providers')->assertForbidden();
});

it('builds the follow-up emails without a broken link', function () {
    $island = Island::factory()->create(['status' => 'live']);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id]);

    foreach ([PostStayCheckIn::class, EnquiryFollowUp::class, ReviewInvitation::class] as $class) {
        expect((new $class($enquiry))->toMail((object) [])->actionUrl)->toStartWith('http');
    }
    $this->get('/contact')->assertOk()->assertSee('A live video walkthrough');
});
