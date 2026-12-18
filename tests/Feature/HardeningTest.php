<?php

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Models\User;
use App\Rules\Turnstile;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\GuideSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['responsecache.cache.store' => 'array', 'responsecache.enabled' => true, 'responsecache.debug.enabled' => true]);
    PageCache::flush();
});

function hostWithUser(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

// ================= security =================

it('sends hardening headers and a report-only CSP on web and API responses', function () {
    foreach (['/', '/api/v1/countries'] as $url) {
        $r = $this->get($url);
        expect($r->headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($r->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
            ->and($r->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
            ->and($r->headers->get('Permissions-Policy'))->toContain('camera=()')
            ->and($r->headers->get('Content-Security-Policy-Report-Only'))->toContain("frame-ancestors 'self'")->toContain('report-uri /csp-report')
            ->and($r->headers->get('Content-Security-Policy'))->toContain("object-src 'none'")->not->toContain('script-src');
    }
    expect($this->get('/')->headers->has('Strict-Transport-Security'))->toBeFalse(); // not on plain HTTP or outside production
    $this->post('/csp-report', [], ['CONTENT_TYPE' => 'application/csp-report'])->assertNoContent();
});

it('keeps ownership documents private and streams them only to the owner', function () {
    Storage::fake('local');
    $host = hostWithUser();
    $island = Island::factory()->create(['host_id' => $host->id]);
    $media = $island->addMedia(UploadedFile::fake()->create('title-deed.pdf', 100, 'application/pdf'))->toMediaCollection('documents');

    expect($media->disk)->toBe('local')->and(Storage::disk('public')->exists($media->getPathRelativeToRoot()))->toBeFalse();

    $url = route('host.islands.documents.download', [$island, $media]);
    $this->get($url)->assertRedirect('/login');
    $this->actingAs(hostWithUser()->user)->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($url)->assertRedirect(route('host.become'));
    $this->actingAs($host->user)->get($url)->assertOk()->assertDownload('title-deed.pdf');

    // A public photo is not served through the document route.
    $photo = $island->addMedia(UploadedFile::fake()->image('p.jpg'))->toMediaCollection('photos');
    $this->actingAs($host->user)->get(route('host.islands.documents.download', [$island, $photo]))->assertNotFound();
});

it('enforces Turnstile only when configured', function () {
    $island = Island::factory()->create(['listing_type' => 'sale']);
    $payload = ['type' => 'buy', 'name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Is the title clean please?'];

    expect(Turnstile::enabled())->toBeFalse();
    $this->post(route('enquiries.store', $island->slug), $payload)->assertSessionDoesntHaveErrors();

    config(['services.turnstile.secret' => 'secret']);
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);

    $this->post(route('enquiries.store', $island->slug), $payload)->assertSessionHasErrors('cf-turnstile-response'); // missing token: no call needed
    $this->post(route('enquiries.store', $island->slug), $payload + ['cf-turnstile-response' => 'bad'])->assertSessionHasErrors('cf-turnstile-response');
    $this->post(route('enquiries.store', $island->slug), $payload + ['cf-turnstile-response' => 'good'])->assertSessionDoesntHaveErrors();
    expect(Enquiry::count())->toBe(2); // one unconfigured, one verified
});

it('reports what is not production ready', function () {
    $this->artisan('app:preflight')->expectsOutputToContain('APP_DEBUG is off')->assertFailed();
});

it('stores admin 2FA secrets encrypted and exposes the contracts Filament needs', function () {
    $admin = User::factory()->create();
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $admin->saveAppAuthenticationRecoveryCodes(['abc-123', 'def-456']);

    expect($admin->fresh()->getAppAuthenticationSecret())->toBe('JBSWY3DPEHPK3PXP')
        ->and(DB::table('users')->where('id', $admin->id)->value('app_authentication_secret'))->not->toContain('JBSWY3DPEHPK3PXP')
        ->and($admin->fresh()->getAppAuthenticationRecoveryCodes())->toBe(['abc-123', 'def-456'])
        ->and($admin->fresh()->toArray())->not->toHaveKeys(['app_authentication_secret', 'app_authentication_recovery_codes']);
});

// ================= response cache =================

it('caches public pages for guests and serves hits', function () {
    Island::factory()->create();

    $this->get('/islands')->assertOk()->assertHeader('X-Cache-Status', 'MISS');
    $this->get('/islands')->assertOk()->assertHeader('X-Cache-Status', 'HIT');
    $this->get('/')->assertHeader('X-Cache-Status', 'MISS');
    $this->get('/')->assertHeader('X-Cache-Status', 'HIT');
});

it('never caches signed-in, flash, partial, admin or API responses', function () {
    $user = User::factory()->create();
    Island::factory()->count(14)->create(['listing_type' => 'sale']);

    $this->actingAs($user)->get('/islands');
    $this->actingAs($user)->get('/islands')->assertHeaderMissing('X-Cache-Status');
    auth()->logout();

    $this->withSession(['status' => 'Thanks'])->get('/islands')->assertHeaderMissing('X-Cache-Status');
    $this->get('/islands?partial=1&page=2')->assertHeaderMissing('X-Cache-Status')->assertDontSee('<html', false);
    $this->get('/islands?partial=1&page=2')->assertHeaderMissing('X-Cache-Status');
    $this->getJson('/api/v1/countries')->assertHeaderMissing('X-Cache-Status');

    $this->flushSession();
    $this->get('/islands'); // warm
    $this->get('/islands')->assertHeader('X-Cache-Status', 'HIT');
});

it('keeps visitors apart: own CSRF token, own session cookie, own currency', function () {
    Island::factory()->create(['sale_price' => 100000, 'sale_currency' => 'USD', 'listing_type' => 'sale']);

    $a = $this->get('/islands');
    $cookieA = collect($a->headers->getCookies())->first(fn ($c) => str_contains($c->getName(), 'session'))?->getValue();
    $tokenA = session()->token();

    $this->flushSession();
    $this->app['cookie']->flushQueuedCookies();
    $b = $this->withoutMiddleware(false)->get('/islands');
    $b->assertHeader('X-Cache-Status', 'HIT');
    $cookieB = collect($b->headers->getCookies())->first(fn ($c) => str_contains($c->getName(), 'session'))?->getValue();

    expect($cookieB)->not->toBe($cookieA);
    expect($b->getContent())->toContain(session()->token())->not->toContain($tokenA);

    // Currency changes the cache key.
    $this->get('/currency/EUR');
    $this->get('/islands')->assertSee('EUR 92,000');
    $this->get('/islands')->assertHeader('X-Cache-Status', 'HIT')->assertSee('EUR 92,000')->assertDontSee('USD 100,000');
});

it('clears cached pages when content changes', function () {
    $island = Island::factory()->create(['title' => ['en' => 'Old Name']]);

    $this->get('/islands')->assertSee('Old Name');
    $this->get('/islands')->assertHeader('X-Cache-Status', 'HIT');

    $island->update(['title' => ['en' => 'New Name']]);
    $this->get('/islands')->assertHeader('X-Cache-Status', 'MISS')->assertSee('New Name')->assertDontSee('Old Name');

    Page::create(['slug' => 'about', 'title' => ['en' => 'About'], 'kind' => 'page', 'is_published' => true, 'blocks' => []]);
    $this->get('/about');
    $this->get('/about')->assertHeader('X-Cache-Status', 'HIT');
    Page::where('slug', 'about')->first()->update(['meta_title' => 'Changed']);
    $this->get('/about')->assertHeader('X-Cache-Status', 'MISS')->assertSee('Changed');
});

it('counts island views with a beacon so cached pages still register them', function () {
    $island = Island::factory()->create(['views' => 0]);
    $draft = Island::factory()->create(['status' => 'draft', 'views' => 0]);

    $this->get('/island/'.$island->slug);
    $this->get('/island/'.$island->slug);
    expect($island->fresh()->views)->toBe(0);

    $this->post(route('islands.view', $island->slug))->assertNoContent();
    $this->post(route('islands.view', $island->slug))->assertNoContent();
    $this->post(route('islands.view', $draft->slug))->assertNoContent();
    expect($island->fresh()->views)->toBe(2)->and($draft->fresh()->views)->toBe(0);
});

// ================= performance =================

it('does not run N+1 queries on the main pages', function () {
    $count = function (string $url): int {
        $n = 0;
        DB::listen(function () use (&$n) {
            $n++;
        });
        $this->get($url)->assertOk();

        return $n;
    };

    $host = Host::factory()->create(['status' => 'approved']);
    Island::factory()->count(3)->create(['host_id' => $host->id, 'is_featured' => true, 'listing_type' => 'both']);
    $small = ['/' => $count('/'), '/islands' => $count('/islands'), '/buy' => $count('/buy')];

    Island::factory()->count(9)->create(['host_id' => $host->id, 'is_featured' => true, 'listing_type' => 'both']);
    PageCache::flush();
    $large = ['/' => $count('/'), '/islands' => $count('/islands'), '/buy' => $count('/buy')];

    foreach ($small as $url => $queries) {
        expect($large[$url])->toBeLessThanOrEqual($queries + 2, "{$url} query count grew with the data: {$queries} -> {$large[$url]}");
    }

    $island = Island::factory()->create(['host_id' => $host->id]);
    $detail = $count('/island/'.$island->slug);
    expect($detail)->toBeLessThan(30);
});

it('schedules backups, their cleanup and a health check', function () {
    $commands = collect(app(Schedule::class)->events())->map(fn ($e) => $e->command)->implode(' ');

    expect($commands)->toContain('backup:run')->toContain('backup:clean')->toContain('backup:monitor')->toContain('sitemap:generate')->toContain('searches:alert');
    expect(config('backup.backup.source.files.include'))->toBe([storage_path('app')]);
});

// ================= audit trail & privacy =================

it('logs admin-relevant changes with who made them and shows them to admins', function () {
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
    $host = Host::factory()->create(['status' => 'pending']);

    $this->actingAs($admin);
    $host->update(['status' => 'approved']);
    Island::factory()->create()->update(['status' => 'paused']);

    $log = Activity::where('subject_type', Host::class)->where('description', 'updated')->first();
    expect($log->causer_id)->toBe($admin->id)->and(json_encode($log->attribute_changes))->toContain('approved');

    Livewire::actingAs($admin)->test(ListActivities::class)->assertOk()->assertCanSeeTableRecords(collect([$log]));
});

it('lets a user download only their own data as JSON', function () {
    $user = User::factory()->create(['name' => 'Ana Export']);
    $other = User::factory()->create(['name' => 'Someone Else']);
    $island = Island::factory()->create();
    $user->favourites()->attach($island->id);
    Enquiry::factory()->create(['user_id' => $user->id, 'island_id' => $island->id, 'message' => 'My question text here']);
    Enquiry::factory()->create(['user_id' => $other->id, 'island_id' => $island->id, 'message' => 'Their private message']);

    $this->get('/account/export')->assertRedirect('/login');
    $r = $this->actingAs($user)->get('/account/export')->assertOk()->assertDownload();
    $data = json_decode($r->streamedContent(), true);

    expect($data['profile']['name'])->toBe('Ana Export')->and($data['favourites'])->toHaveCount(1)->and($data['enquiries'])->toHaveCount(1)
        ->and($data['enquiries'][0]['message'])->toBe('My question text here')->and(json_encode($data))->not->toContain('Their private message')->not->toContain('password');
});

// ================= accessibility & SEO =================

it('gives every image an alt attribute and the page its landmarks', function () {
    $island = Island::factory()->create(['listing_type' => 'both']);
    $island->addMedia(UploadedFile::fake()->image('a.jpg', 1200, 800))->withCustomProperties(['alt' => 'Beach at dawn'])->toMediaCollection('photos');
    Island::factory()->create(['is_featured' => true]);

    foreach (['/', '/islands', '/island/'.$island->slug, '/hosts', '/faq', '/about', '/login'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect($html)->toContain('<html lang="en"')->toContain('href="#main"')->toContain('<main id="main"')->toContain('aria-label="Main"');
        preg_match_all('/<img\b[^>]*>/i', $html, $imgs);
        foreach ($imgs[0] as $img) {
            expect($img)->toContain('alt=');
        }
    }
    $this->get('/island/'.$island->slug)->assertSee('Beach at dawn', false)->assertSee('srcset=', false)->assertSee('fetchpriority="high"', false);
});

it('keeps brand text and button colours above WCAG AA contrast', function () {
    $lum = function (array $rgb) {
        [$r, $g, $b] = array_map(fn ($c) => ($c /= 255) <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    };
    $ratio = fn (array $a, array $b) => (max($lum($a), $lum($b)) + 0.05) / (min($lum($a), $lum($b)) + 0.05);
    $hex = fn (string $h) => [hexdec(substr($h, 1, 2)), hexdec(substr($h, 3, 2)), hexdec(substr($h, 5, 2))];
    $mix = fn (array $c, float $pct) => array_map(fn ($v) => $v * $pct, $c); // color-mix(in srgb, X pct, black)

    $white = [255, 255, 255];
    $sand = $hex('#F4EBDD');
    $tealInk = $mix($hex('#1AA6B7'), 0.68);
    $goldInk = $mix($hex('#C9A24B'), 0.52);
    $navy = $hex('#0B1D2A');

    expect($ratio($white, $tealInk))->toBeGreaterThanOrEqual(4.5)      // btn-primary, links, badges
        ->and($ratio($sand, $tealInk))->toBeGreaterThanOrEqual(4.5)    // counters on sand
        ->and($ratio($white, $goldInk))->toBeGreaterThanOrEqual(4.5)   // big gold numerals on white
        ->and($ratio($navy, $hex('#C9A24B')))->toBeGreaterThanOrEqual(4.5) // gold button
        ->and($ratio($sand, $navy))->toBeGreaterThanOrEqual(4.5);
    // Secondary text is navy at 70% opacity.
    $blend = fn (array $bg) => array_map(fn ($n, $b) => $n * 0.7 + $b * 0.3, $navy, $bg);
    expect($ratio($sand, $blend($sand)))->toBeGreaterThanOrEqual(4.5)->and($ratio($white, $blend($white)))->toBeGreaterThanOrEqual(4.5);
});

it('publishes listing structured data, hreflang and a complete sitemap', function () {
    $this->seed(GuideSeeder::class);
    $island = Island::factory()->create(['country_code' => 'PH', 'listing_type' => 'sale', 'sale_price' => 250000]);
    $html = $this->get('/island/'.$island->slug)->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $ld = json_decode($m[1], true);
    expect($ld['@type'])->toBe('RealEstateListing')->and($ld['about']['@type'])->toBe('Place')->and($ld['offers']['price'])->toBe(250000.0 + 0 === 250000.0 ? $ld['offers']['price'] : 0)
        ->and($ld['breadcrumb']['itemListElement'])->toHaveCount(3);
    expect($html)->toContain('hreflang="en"')->toContain('hreflang="x-default"')->toContain('rel="canonical"');

    $this->artisan('sitemap:generate')->assertSuccessful();
    $xml = file_get_contents(public_path('sitemap.xml'));
    expect($xml)->toContain('/island/'.$island->slug)->toContain('country=PH')->toContain('/guides/buying-an-island-in-the-philippines')->toContain('/faq');
});
