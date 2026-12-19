<?php

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use App\Models\WantedPost;
use App\Notifications\WantedReply;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('starts a deal from an enquiry once, with the broker commission worked out', function () {
    $host = Host::factory()->create(['is_broker' => true, 'commission_percent' => '2.50']);
    $island = Island::factory()->create(['host_id' => $host->id, 'sale_price' => '1234567.89', 'sale_currency' => 'USD']);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'offer_amount' => null]);

    $deal = Deal::fromEnquiry($enquiry);
    Deal::fromEnquiry($enquiry);

    expect(Deal::count())->toBe(1)->and($deal->host_id)->toBe($host->id)->and($deal->commission_amount)->toBe('30864.20');

    $deal->update(['commission_percent' => null]);
    expect($deal->commission_amount)->toBeNull();
});

it('shows a broker their terms and deals, without buyer names or staff notes', function () {
    $user = User::factory()->create();
    $user->assignRole('host');
    $host = Host::factory()->create(['user_id' => $user->id, 'status' => 'approved', 'is_broker' => true, 'commission_percent' => '3.00', 'agreement_signed_on' => now()->toDateString()]);
    Deal::create(['host_id' => $host->id, 'buyer_name' => 'Private Buyer', 'sale_value' => 1000, 'commission_percent' => 3, 'notes' => 'secret staff note']);

    $this->actingAs($user)->get(route('host.dashboard'))->assertOk()->assertSee('Commission 3%')->assertSee('USD 30.00')->assertDontSee('secret staff note')->assertDontSee('Private Buyer');
});

it('keeps wanted posts off the board until approved and never shows who wrote them', function () {
    $this->post(route('wanted.store'), ['name' => 'Hidden Person', 'email' => 'hidden@example.test', 'listing_type' => 'sale', 'currency' => 'USD', 'consent' => '1', 'status' => 'approved',
        'description' => 'A small island with fresh water for a family.'])->assertSessionHasNoErrors();
    $post = WantedPost::sole();
    expect($post->status)->toBe('pending');
    $this->get(route('wanted'))->assertDontSee('fresh water for a family');

    $post->update(['status' => 'approved']);
    app(PageCache::class)::flush();
    $this->get('/wanted?v=2')->assertSee('fresh water for a family')->assertDontSee('Hidden Person')->assertDontSee('hidden@example.test');

    $this->travel(WantedPost::DAYS + 1)->days();
    app(PageCache::class)::flush();
    $this->get('/wanted?v=3')->assertDontSee('fresh water for a family');
});

it('lets only approved hosts reply to a wanted post', function () {
    Notification::fake();
    $post = WantedPost::create(['name' => 'B', 'email' => 'b@example.test', 'description' => 'Looking for a lake island to rent.', 'status' => 'approved']);
    $body = ['message' => 'We have an island that may suit you, see the listing.'];

    $this->post(route('wanted.reply', $post->id), $body)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post(route('wanted.reply', $post->id), $body)->assertForbidden();

    $user = User::factory()->create();
    Host::factory()->create(['user_id' => $user->id, 'status' => 'approved']);
    $this->actingAs($user)->post(route('wanted.reply', $post->id), $body)->assertSessionHasNoErrors();

    expect($post->fresh()->replies_count)->toBe(1);
    Notification::assertSentOnDemand(WantedReply::class);
});

it('keeps the pipeline and the board screens for admins', function () {
    $user = User::factory()->create();
    $user->assignRole('host');
    $this->actingAs($user)->get('/admin/deals')->assertForbidden();
    $this->actingAs($user)->get('/admin/wanted-posts')->assertForbidden();
});
