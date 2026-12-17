<?php

use App\Actions\Islands\AttachIslandMedia;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use App\Support\LeadScore;
use App\Support\ListingQuality;
use App\Support\ViewCounter;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function growthHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

// ---------- daily views ----------

it('counts views per day and shows the last 30 days on the host dashboard', function () {
    $host = growthHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);

    foreach (range(1, 3) as $i) {
        $this->post(route('islands.view', $island->slug))->assertNoContent();
    }
    $this->travel(-2)->days();
    $this->post(route('islands.view', $island->slug));
    $this->travelBack();

    expect($island->fresh()->views)->toBe(4)->and(DB::table('island_view_days')->where('island_id', $island->id)->count())->toBe(2);
    $series = app(ViewCounter::class)->series([$island->id]);
    expect($series[$island->id])->toHaveCount(30)->and(end($series[$island->id]))->toBe(3)->and($series[$island->id][27])->toBe(1)->and(array_sum($series[$island->id]))->toBe(4);

    $this->actingAs($host->user)->get(route('host.dashboard'))->assertSee('4 views in 30 days')->assertSee('<polyline', false);
});

it('only counts live islands and forgets daily numbers after 400 days', function () {
    $draft = Island::factory()->create(['status' => 'draft']);
    $this->post(route('islands.view', $draft->slug))->assertNoContent();
    expect(DB::table('island_view_days')->count())->toBe(0);

    $live = Island::factory()->create(['status' => 'live']);
    DB::table('island_view_days')->insert([['island_id' => $live->id, 'day' => now()->subDays(401)->toDateString(), 'views' => 9], ['island_id' => $live->id, 'day' => now()->subDays(10)->toDateString(), 'views' => 2]]);
    $this->artisan('data:prune')->assertSuccessful();

    expect(DB::table('island_view_days')->pluck('views')->all())->toBe([2]);
    expect(app(ViewCounter::class)->sparkline([0, 0, 0]))->toBe('0,24 50,24 100,24');
});

// ---------- lead score ----------

it('rates enquiries so hosts can answer the serious ones first', function () {
    $score = new LeadScore;
    $island = Island::factory()->create();
    $user = User::factory()->create();

    $weak = Enquiry::factory()->make(['island_id' => $island->id, 'user_id' => null, 'phone' => null, 'message' => 'Hi', 'check_in' => null]);
    $normal = Enquiry::factory()->make(['island_id' => $island->id, 'user_id' => $user->id, 'phone' => null, 'message' => 'Hello there', 'check_in' => null]);
    $strong = Enquiry::factory()->make(['island_id' => $island->id, 'user_id' => $user->id, 'phone' => '+63 900 000', 'message' => 'We would like a viewing in March and have our lawyer ready to check the title. '.str_repeat('Details. ', 12), 'check_in' => null]);
    $offer = Enquiry::factory()->make(['island_id' => $island->id, 'user_id' => $user->id, 'phone' => null, 'message' => 'Offer attached', 'check_in' => null, 'offer_amount' => 500000]);

    expect($score->label($weak))->toBe('low')->and($score->label($normal))->toBe('normal')->and($score->label($strong))->toBe('strong')->and($score->label($offer))->toBe('strong');
    expect($score->score($strong))->toBeGreaterThan($score->score($normal));
});

it('shows the lead label on each enquiry in the host inbox', function () {
    $host = growthHost();
    $island = Island::factory()->create(['host_id' => $host->id]);
    Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'user_id' => null, 'phone' => null, 'message' => 'Hi there friend', 'check_in' => null]);

    $this->actingAs($host->user)->get(route('host.enquiries'))->assertSee('Low detail');
});

// ---------- photo checks ----------

it('keeps the size and fingerprint of each photo and tells the host about small or repeated ones', function () {
    $host = growthHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'draft']);
    $attach = app(AttachIslandMedia::class);

    $attach($island, [UploadedFile::fake()->image('small.jpg', 300, 200), UploadedFile::fake()->image('big.jpg', 1600, 1000)], 'Beach');
    $attach($island, [UploadedFile::fake()->image('small2.jpg', 300, 200)], 'Beach'); // same content as the first small one

    $media = $island->media()->where('collection_name', 'photos')->get();
    expect($media->map(fn ($m) => $m->getCustomProperty('width'))->sort()->values()->all())->toBe([300, 300, 1600])->and($media->first()->getCustomProperty('sha1'))->toHaveLength(40);

    $tips = implode(' | ', (new ListingQuality)->assess($island->fresh()->load('media'))['tips']);
    expect($tips)->toContain('2 photo(s) are under 1000 pixels wide')->toContain('1 photo(s) were uploaded more than once');

    $clean = Island::factory()->create(['host_id' => $host->id, 'status' => 'draft']);
    $attach($clean, [UploadedFile::fake()->image('a.jpg', 1600, 1000)], 'Beach');
    expect(implode(' | ', (new ListingQuality)->assess($clean->fresh()->load('media'))['tips']))->not->toContain('pixels wide')->not->toContain('more than once');
});

// ---------- embed ----------

it('serves a small island card that other websites may frame, and nothing else may be framed by them', function () {
    $island = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Embeddable Cay'], 'sale_price' => 750000, 'sale_currency' => 'USD']);

    $embed = $this->get(route('islands.embed', $island->slug))->assertOk()->assertSee('Embeddable Cay')->assertSee('USD 750,000')->assertSee(route('islands.show', $island->slug), false);
    expect($embed->headers->get('X-Frame-Options'))->toBeNull()->and($embed->headers->get('Content-Security-Policy-Report-Only'))->toContain('frame-ancestors *')->and($embed->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');

    $page = $this->get('/island/'.$island->slug);
    expect($page->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')->and($page->headers->get('Content-Security-Policy-Report-Only'))->toContain("frame-ancestors 'self'");

    $this->get(route('islands.embed', Island::factory()->create(['status' => 'draft'])->slug))->assertNotFound();
});

it('gives a host the embed code for each live island on the dashboard', function () {
    $host = growthHost();
    $live = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    $draft = Island::factory()->create(['host_id' => $host->id, 'status' => 'draft']);

    $page = $this->actingAs($host->user)->get(route('host.dashboard'))->assertSee('Show this island on your website')->assertSee(route('islands.embed', $live->slug), false);
    expect($page->getContent())->not->toContain(route('islands.embed', $draft->slug));
});

// ---------- high contrast, offline ----------

it('offers a high-contrast switch that is applied before the page paints', function () {
    $html = $this->get('/')->assertOk()->assertSee('High contrast')->getContent();

    expect($html)->toContain("localStorage.getItem('contrast')==='high'")->toContain('aria-pressed');
    expect(strpos($html, "localStorage.getItem('contrast')"))->toBeLessThan(strpos($html, '/build/assets/app-'));
    $css = collect(glob(public_path('build/assets/app-*.css')))->map(fn ($f) => file_get_contents($f))->implode('');
    expect($css)->toContain('html.hc');
});

it('lets only signed-out island pages be kept offline, and ships a service worker that respects that', function () {
    $island = Island::factory()->create(['status' => 'live']);

    $this->get('/island/'.$island->slug)->assertHeader('X-Offline-OK', '1');
    $this->get('/')->assertHeaderMissing('X-Offline-OK');
    $this->actingAs(User::factory()->create())->get('/island/'.$island->slug)->assertHeaderMissing('X-Offline-OK');

    $worker = file_get_contents(public_path('sw.js'));
    expect($worker)->toContain('X-Offline-OK')->toContain('/offline.html')->toContain("request.method !== 'GET'")->not->toContain('/account')->not->toContain('/host');
    expect(file_get_contents(public_path('offline.html')))->toContain('You are offline');
    $js = collect(glob(public_path('build/assets/app-*.js')))->map(fn ($f) => file_get_contents($f))->implode('');
    expect($js)->toContain('/sw.js');
});
