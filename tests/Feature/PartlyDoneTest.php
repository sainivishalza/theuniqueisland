<?php

use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use App\Notifications\ReviewInvitation;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('filters by travel time from the airport and shows it', function () {
    $near = Island::factory()->create(['status' => 'live', 'airport_minutes' => 40]);
    $far = Island::factory()->create(['status' => 'live', 'airport_minutes' => 300]);

    $slugs = collect($this->getJson('/api/v1/islands?max_airport_minutes=60&per_page=50')->assertOk()->json('data'))->pluck('slug');
    expect($slugs)->toContain($near->slug)->not->toContain($far->slug);
    $this->get(route('islands.show', $near->slug))->assertSee('Minutes from airport');
});

it('shows how an island fits the wishes in the address and ignores nonsense', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'area_ha' => 10]);

    $this->get(route('islands.show', $island->slug).'?listing=sale&min_area=5')->assertSee('100% of your wishes');
    $this->get(route('islands.show', $island->slug).'?min_area=abc&island_type=moon')->assertOk()->assertDontSee('of your wishes');
});

it('invites a signed-up guest to review once, when the host marks the enquiry completed', function () {
    Notification::fake();
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = Island::factory()->create(['status' => 'live', 'host_id' => $host->id]);
    $guest = User::factory()->create();
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'user_id' => $guest->id]);

    $this->actingAs($host->user)->patch(route('host.enquiries.update', $enquiry), ['status' => 'completed']);
    $this->patch(route('host.enquiries.update', $enquiry), ['status' => 'contacted']);
    $this->patch(route('host.enquiries.update', $enquiry), ['status' => 'completed']);

    Notification::assertSentToTimes($guest, ReviewInvitation::class, 1);
});

it('has a search box on the FAQ and a saved list on the offline page', function () {
    $this->get(route('faq'))->assertOk()->assertSee('Search the questions');
    expect(file_get_contents(public_path('offline.html')))->toContain("localStorage.getItem('recent')");
});
