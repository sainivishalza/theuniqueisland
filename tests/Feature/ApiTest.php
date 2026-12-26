<?php

use App\Models\ApiKey;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Models\User;
use App\Notifications\HostApproved;
use App\Notifications\IslandStatusChanged;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function apiUser(string $role = 'user'): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole($role));
}

function apiHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

function tokenFor(User $u): array
{
    return ['Authorization' => 'Bearer '.$u->createToken('t')->plainTextToken];
}

// ================= public =================

it('searches islands with the same filters as the website and paginates', function () {
    Island::factory()->create(['listing_type' => 'sale', 'country_code' => 'PH', 'sale_price' => 100000, 'area_ha' => 10, 'lat' => 14.5, 'lng' => 121]);
    Island::factory()->create(['listing_type' => 'sale', 'country_code' => 'FJ', 'sale_price' => 100000, 'area_ha' => 10, 'lat' => -17.7, 'lng' => 178]);
    Island::factory()->create(['listing_type' => 'rent', 'sale_price' => null, 'rent_price_night' => 400, 'country_code' => 'PH']);
    Island::factory()->create(['country_code' => 'PH', 'status' => 'draft']);

    $this->getJson('/api/v1/islands')->assertOk()->assertJsonCount(3, 'data')->assertJsonStructure(['data' => [['id', 'slug', 'title', 'prices', 'location', 'photos', 'url']], 'links', 'meta']);
    $this->getJson('/api/v1/islands?listing=sale&country=PH&max_price=150000')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/islands?near_lat=14.5&near_lng=121&radius_km=100')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/islands?per_page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3);
    $this->getJson('/api/v1/islands?per_page=500')->assertStatus(422)->assertJsonPath('error.code', 'validation_failed')->assertJsonStructure(['error' => ['details' => ['per_page']]]);
    $this->getJson('/api/v1/islands?near_lat=10')->assertStatus(422);
});

it('hides moderation fields from the public but shows them to the owner', function () {
    $host = apiHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'views' => 7]);

    $this->getJson("/api/v1/islands/{$island->slug}")->assertOk()->assertJsonMissingPath('data.status')->assertJsonMissingPath('data.views')->assertJsonPath('data.slug', $island->slug);
    $this->getJson("/api/v1/islands/{$island->slug}", tokenFor($host->user))->assertJsonPath('data.status', 'live')->assertJsonPath('data.views', 7);
});

it('returns a uniform 404 for missing or non-live islands', function () {
    $draft = Island::factory()->create(['status' => 'draft']);

    foreach (["/api/v1/islands/{$draft->slug}", '/api/v1/islands/nope', '/api/v1/islands/nope/similar', '/api/v1/islands/nope/availability', '/api/v1/pages/nope', '/api/v1/hosts/9999'] as $url) {
        $this->getJson($url)->assertNotFound()->assertJsonPath('error.code', 'not_found')->assertJsonStructure(['error' => ['code', 'message']]);
    }
});

it('serves similar islands, availability, catalog data and public settings', function () {
    $a = Island::factory()->create(['country_code' => 'PH']);
    Island::factory()->create(['country_code' => 'PH']);
    $a->availability()->create(['date_from' => now()->addDays(3), 'date_to' => now()->addDays(5), 'status' => 'booked']);
    $host = Host::factory()->create(['status' => 'approved']);
    Host::factory()->create(['status' => 'pending']);
    Page::create(['slug' => 'about', 'title' => ['en' => 'About'], 'kind' => 'page', 'is_published' => true, 'blocks' => []]);
    Page::create(['slug' => 'hidden', 'title' => ['en' => 'Hidden'], 'kind' => 'page', 'is_published' => false]);
    Page::create(['slug' => 'g1', 'title' => ['en' => 'Guide'], 'kind' => 'guide', 'is_published' => true]);

    $this->getJson("/api/v1/islands/{$a->slug}/similar")->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/islands/{$a->slug}/availability")->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'booked');
    $this->getJson('/api/v1/countries')->assertOk()->assertJsonPath('data.0.code', 'PH');
    $this->getJson('/api/v1/hosts')->assertOk()->assertJsonCount(3, 'data'); // pending hosts are excluded
    $this->getJson("/api/v1/hosts/{$host->id}")->assertOk()->assertJsonPath('data.id', $host->id);
    $this->getJson('/api/v1/pages/about')->assertOk()->assertJsonPath('data.title', 'About');
    $this->getJson('/api/v1/pages/hidden')->assertNotFound();
    $this->getJson('/api/v1/guides')->assertJsonCount(2, 'data'); // g1 and "How to pay safely", which a migration adds
    $this->getJson('/api/v1/guides/g1')->assertOk();
    $this->getJson('/api/v1/settings/public')->assertOk()->assertJsonStructure(['data' => ['site_name', 'colors' => ['teal'], 'fx_rates']])->assertJsonMissingPath('data.analytics_id');
});

it('accepts enquiries over the API and validates them', function () {
    Mail::fake();
    $island = Island::factory()->create();

    $this->postJson("/api/v1/islands/{$island->slug}/enquiries", ['type' => 'buy', 'name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Is the title clean please?'])
        ->assertCreated()->assertJsonPath('data.status', 'new');
    expect(Enquiry::count())->toBe(1);

    $this->postJson("/api/v1/islands/{$island->slug}/enquiries", ['type' => 'rent', 'name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Looking for a week here'])
        ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['check_in', 'check_out']]]);
    // Fields meant only for the web form must not break an API enquiry.
    $this->postJson("/api/v1/islands/{$island->slug}/enquiries", ['type' => 'buy', 'name' => 'Ana', 'email' => 'ana2@example.test', 'message' => 'Is the title clean please?', 'also' => ['x'], 'claim' => true])->assertCreated();
    $this->postJson('/api/v1/islands/nope/enquiries', ['type' => 'buy', 'name' => 'A', 'email' => 'a@b.co', 'message' => 'long enough message'])->assertNotFound();
});

it('sets cache headers with ETag and answers 304, but never caches signed-in responses', function () {
    $island = Island::factory()->create();

    $first = $this->getJson('/api/v1/countries')->assertOk();
    expect($first->headers->get('Cache-Control'))->toContain('public')->and($first->headers->get('ETag'))->not->toBeNull();

    $this->getJson('/api/v1/countries', ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);

    $authed = $this->getJson("/api/v1/islands/{$island->slug}", tokenFor(apiUser()));
    expect($authed->headers->get('Cache-Control'))->toContain('no-store')->and($authed->headers->has('ETag'))->toBeFalse();
});

it('sends CORS headers only to known websites', function () {
    config(['cors.allowed_origins' => ['https://partner.example', 'https://theuniqueisland.com']]);

    $this->getJson('/api/v1/countries', ['Origin' => 'https://partner.example'])->assertHeader('Access-Control-Allow-Origin', 'https://partner.example');
    $this->call('OPTIONS', '/api/v1/islands', [], [], [], ['HTTP_ORIGIN' => 'https://partner.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET'])->assertSuccessful()->assertHeader('Access-Control-Allow-Origin', 'https://partner.example');
    expect($this->getJson('/api/v1/countries', ['Origin' => 'https://evil.example'])->headers->get('Access-Control-Allow-Origin'))->not->toBeIn(['*', 'https://evil.example']);
});

it('rate limits anonymous callers and honours partner keys', function () {
    foreach (range(1, 60) as $i) {
        $this->getJson('/api/v1/countries')->assertOk();
    }
    $this->getJson('/api/v1/countries')->assertStatus(429)->assertJsonPath('error.code', 'too_many_requests');

    [$plain, $cols] = ApiKey::generate();
    ApiKey::create(['name' => 'tiny', 'rate_limit_per_minute' => 2] + $cols);
    $this->getJson('/api/v1/countries', ['X-API-Key' => $plain])->assertOk();
    $this->getJson('/api/v1/countries', ['X-API-Key' => $plain])->assertOk();
    $this->getJson('/api/v1/countries', ['X-API-Key' => $plain])->assertStatus(429);

    $this->getJson('/api/v1/countries', ['X-API-Key' => 'tui_wrong'])->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    ApiKey::query()->update(['is_active' => false]);
    $this->getJson('/api/v1/countries', ['X-API-Key' => $plain])->assertUnauthorized();
});

// ================= auth =================

it('registers, logs in, reads and updates the profile, and logs out', function () {
    $r = $this->postJson('/api/v1/auth/register', ['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'correct-horse-battery', 'password_confirmation' => 'correct-horse-battery'])->assertCreated();
    $r->assertJsonStructure(['token', 'user' => ['id', 'email', 'roles']])->assertJsonPath('user.roles.0', 'user');

    $this->postJson('/api/v1/auth/register', ['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'short', 'password_confirmation' => 'short'])->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['email', 'password']]]);
    $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'wrong-password-here'])->assertStatus(422);

    $token = $this->postJson('/api/v1/auth/login', ['email' => 'ana@example.test', 'password' => 'correct-horse-battery'])->assertOk()->json('token');
    $h = ['Authorization' => "Bearer {$token}"];

    $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonPath('data.email', 'ana@example.test');
    $this->putJson('/api/v1/me', ['name' => 'Ana B', 'currency' => 'EUR'], $h)->assertOk()->assertJsonPath('data.currency', 'EUR');
    $this->putJson('/api/v1/me', ['currency' => 'XXX'], $h)->assertStatus(422);

    $this->postJson('/api/v1/auth/logout', [], $h)->assertNoContent();
    expect(User::firstWhere('email', 'ana@example.test')->tokens()->count())->toBe(1); // only the register token remains
});

it('rejects unauthenticated access with the uniform 401', function () {
    foreach (['/api/v1/me', '/api/v1/favourites', '/api/v1/saved-searches', '/api/v1/my/enquiries', '/api/v1/host/islands', '/api/v1/admin/islands'] as $url) {
        $this->getJson($url)->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
    }
    $this->getJson('/api/v1/me', ['Authorization' => 'Bearer garbage'])->assertUnauthorized();
});

it('handles password reset without revealing accounts', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'real@example.test']);

    $a = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'real@example.test'])->assertOk()->json();
    $b = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.test'])->assertOk()->json();
    expect($a)->toBe($b);

    $token = Password::createToken($user);
    $user->createToken('old');
    $this->postJson('/api/v1/auth/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'a-brand-new-password', 'password_confirmation' => 'a-brand-new-password'])->assertOk();
    expect($user->tokens()->count())->toBe(0);
    $this->postJson('/api/v1/auth/reset-password', ['token' => 'bad', 'email' => $user->email, 'password' => 'a-brand-new-password', 'password_confirmation' => 'a-brand-new-password'])->assertStatus(422);
});

it('reports social login as unavailable until configured', function () {
    $this->postJson('/api/v1/auth/social', ['provider' => 'google', 'access_token' => 'x'])->assertNotFound()->assertJsonPath('error.code', 'not_found');
    $this->postJson('/api/v1/auth/social', ['provider' => 'twitter', 'access_token' => 'x'])->assertStatus(422);
});

// ================= user =================

it('manages favourites, saved searches, enquiries and reviews for the signed-in user', function () {
    $user = apiUser();
    $h = tokenFor($user);
    $island = Island::factory()->create();

    $this->putJson("/api/v1/favourites/{$island->slug}", [], $h)->assertNoContent();
    $this->putJson("/api/v1/favourites/{$island->slug}", [], $h)->assertNoContent();
    $this->getJson('/api/v1/favourites', $h)->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/favourites/{$island->slug}", [], $h)->assertNoContent();
    $this->getJson('/api/v1/favourites', $h)->assertJsonCount(0, 'data');
    $this->putJson('/api/v1/favourites/nope', [], $h)->assertNotFound();

    $id = $this->postJson('/api/v1/saved-searches', ['name' => 'PH sale', 'filters' => ['country' => 'PH']], $h)->assertCreated()->json('data.id');
    $this->postJson('/api/v1/saved-searches', ['name' => 'x'], $h)->assertStatus(422);
    $this->getJson('/api/v1/saved-searches', $h)->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/saved-searches/{$id}", [], $h)->assertNoContent();
    $this->deleteJson("/api/v1/saved-searches/{$id}", [], $h)->assertNotFound();

    Enquiry::factory()->create(['user_id' => $user->id, 'island_id' => $island->id, 'status' => 'completed']);
    Enquiry::factory()->create(['message' => 'Not mine, should not be listed']);
    $this->getJson('/api/v1/my/enquiries', $h)->assertJsonCount(1, 'data');

    $this->postJson("/api/v1/islands/{$island->slug}/reviews", ['rating' => 5, 'body' => 'Great'], $h)->assertCreated()->assertJsonPath('data.status', 'pending');
    $this->postJson("/api/v1/islands/{$island->slug}/reviews", ['rating' => 4], $h)->assertStatus(409);
    $this->getJson('/api/v1/my/reviews', $h)->assertJsonCount(1, 'data');

    app('auth')->forgetGuards(); // a new token means a new user; drop the cached guard user
    $stranger = tokenFor(apiUser());
    $this->postJson("/api/v1/islands/{$island->slug}/reviews", ['rating' => 5], $stranger)->assertForbidden()->assertJsonPath('error.code', 'forbidden');
});

// ================= host =================

it('keeps ordinary users and pending hosts out of the host API', function () {
    $this->getJson('/api/v1/host/islands', tokenFor(apiUser()))->assertForbidden()->assertJsonPath('error.code', 'forbidden');

    $pending = Host::factory()->create(['status' => 'pending']);
    $this->getJson('/api/v1/host/stats', tokenFor($pending->user))->assertForbidden();
});

it('lets a host create, edit, upload to, submit and manage an island', function () {
    $host = apiHost();
    $h = tokenFor($host->user);

    $id = $this->postJson('/api/v1/host/islands', ['title' => 'Coral Key', 'listing_type' => 'both', 'country_code' => 'PH'], $h)->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
    $this->postJson('/api/v1/host/islands', ['title' => 'x'], $h)->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['listing_type', 'country_code']]]);

    // Not ready yet: lists what is missing.
    $this->postJson("/api/v1/host/islands/{$id}/submit", ['confirm_ownership' => 1, 'confirm_no_deposit' => 1], $h)->assertStatus(422)->assertJsonPath('error.code', 'not_ready')->assertJsonStructure(['error' => ['details' => ['missing']]]);

    $this->putJson("/api/v1/host/islands/{$id}", [
        'lat' => 10.5, 'lng' => 119.2, 'area_ha' => 12, 'island_type' => 'ocean', 'ownership_type' => 'torrens_title', 'sale_price' => 450000, 'rent_price_night' => 900,
        'description' => str_repeat('A quiet coral island with white sand. ', 4), 'amenities' => ['solar'],
    ], $h)->assertOk()->assertJsonPath('data.area_ha', 12)->assertJsonPath('data.title', 'Coral Key');
    $this->putJson("/api/v1/host/islands/{$id}", ['amenities' => ['teleporter']], $h)->assertStatus(422);

    $photos = collect(range(1, 5))->map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 1200, 800))->all();
    $this->postJson("/api/v1/host/islands/{$id}/media", ['photos' => $photos], $h)->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['alt']]]);
    $this->postJson("/api/v1/host/islands/{$id}/media", ['photos' => $photos, 'alt' => 'Beach'], $h)->assertCreated()->assertJsonPath('data.photos', 5);

    $this->postJson("/api/v1/host/islands/{$id}/submit", [], $h)->assertStatus(422); // confirmations missing
    $this->postJson("/api/v1/host/islands/{$id}/submit", ['confirm_ownership' => 1, 'confirm_no_deposit' => 1], $h)->assertOk()->assertJsonPath('data.status', 'pending');
    $this->postJson("/api/v1/host/islands/{$id}/submit", ['confirm_ownership' => 1, 'confirm_no_deposit' => 1], $h)->assertStatus(409);

    $this->getJson('/api/v1/host/islands', $h)->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/host/islands/{$id}", $h)->assertOk();

    // Go live (as an admin would), then manage status.
    Island::find($id)->update(['status' => 'live']);
    $this->postJson("/api/v1/host/islands/{$id}/status", ['action' => 'resume'], $h)->assertStatus(409);
    $this->postJson("/api/v1/host/islands/{$id}/status", ['action' => 'pause'], $h)->assertOk()->assertJsonPath('data.status', 'paused');
    $this->postJson("/api/v1/host/islands/{$id}/status", ['action' => 'resume'], $h)->assertJsonPath('data.status', 'live');
    $this->postJson("/api/v1/host/islands/{$id}/status", ['action' => 'sold'], $h)->assertJsonPath('data.status', 'sold');
    $this->postJson("/api/v1/host/islands/{$id}/status", ['action' => 'explode'], $h)->assertStatus(422);

    $this->deleteJson("/api/v1/host/islands/{$id}", [], $h)->assertNoContent();
});

it('forbids a host from touching another host\'s island in the API', function () {
    $owner = apiHost();
    $island = Island::factory()->create(['host_id' => $owner->id]);
    $block = $island->availability()->create(['date_from' => now()->addDay(), 'date_to' => now()->addDays(2), 'status' => 'blocked']);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id]);
    $media = $island->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('photos');
    $h = tokenFor(apiHost()->user);

    foreach ([
        ['GET', "/api/v1/host/islands/{$island->id}", []], ['PUT', "/api/v1/host/islands/{$island->id}", ['title' => 'Hijack']],
        ['DELETE', "/api/v1/host/islands/{$island->id}", []], ['POST', "/api/v1/host/islands/{$island->id}/submit", []],
        ['POST', "/api/v1/host/islands/{$island->id}/status", ['action' => 'pause']], ['POST', "/api/v1/host/islands/{$island->id}/media", []],
        ['DELETE', "/api/v1/host/islands/{$island->id}/media/{$media->id}", []], ['GET', "/api/v1/host/islands/{$island->id}/availability", []],
        ['POST', "/api/v1/host/islands/{$island->id}/availability", []], ['DELETE', "/api/v1/host/islands/{$island->id}/availability/{$block->id}", []],
        ['PATCH', "/api/v1/host/enquiries/{$enquiry->id}", ['status' => 'closed']],
    ] as [$method, $url, $body]) {
        $this->json($method, $url, $body, $h)->assertForbidden();
    }
    expect($island->fresh()->getTranslation('title', 'en'))->not->toBe('Hijack')->and($enquiry->fresh()->status)->toBe('new');
});

it('gives hosts availability, enquiries and stats', function () {
    $host = apiHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'views' => 5]);
    $h = tokenFor($host->user);
    $other = Enquiry::factory()->create();

    $from = now()->addDays(5)->toDateString();
    $to = now()->addDays(7)->toDateString();
    $blockId = $this->postJson("/api/v1/host/islands/{$island->id}/availability", ['date_from' => $from, 'date_to' => $to, 'status' => 'blocked'], $h)->assertCreated()->json('data.id');
    $this->postJson("/api/v1/host/islands/{$island->id}/availability", ['date_from' => $to, 'date_to' => $from, 'status' => 'blocked'], $h)->assertStatus(422);
    $this->getJson("/api/v1/host/islands/{$island->id}/availability", $h)->assertJsonCount(1, 'data');
    $this->deleteJson("/api/v1/host/islands/{$island->id}/availability/{$blockId}", [], $h)->assertNoContent();

    $mine = Enquiry::factory()->create(['island_id' => $island->id]);
    $this->getJson('/api/v1/host/enquiries', $h)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
    $this->getJson('/api/v1/host/enquiries?status=closed', $h)->assertJsonCount(0, 'data');
    $this->patchJson("/api/v1/host/enquiries/{$mine->id}", ['status' => 'completed'], $h)->assertOk()->assertJsonPath('data.status', 'completed');
    $this->patchJson("/api/v1/host/enquiries/{$mine->id}", ['status' => 'bogus'], $h)->assertStatus(422);
    $this->patchJson("/api/v1/host/enquiries/{$other->id}", ['status' => 'closed'], $h)->assertForbidden();

    $this->getJson('/api/v1/host/stats', $h)->assertOk()->assertJsonPath('data.islands', 1)->assertJsonPath('data.views', 5)->assertJsonPath('data.enquiries', 1);
});

// ================= admin =================

it('keeps non-admins out of the admin API', function () {
    foreach ([apiUser(), apiHost()->user] as $u) {
        foreach (['/api/v1/admin/islands', '/api/v1/admin/users', '/api/v1/admin/pages', '/api/v1/admin/settings'] as $url) {
            $this->getJson($url, tokenFor($u))->assertForbidden();
        }
    }
});

it('lets an admin moderate islands and hosts', function () {
    Notification::fake();
    $h = tokenFor(apiUser('admin'));
    $pending = Island::factory()->create(['status' => 'pending']);
    $live = Island::factory()->create();
    $applicant = Host::factory()->create(['status' => 'pending']);

    $this->getJson('/api/v1/admin/islands', $h)->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/admin/islands?status=live', $h)->assertJsonCount(1, 'data');
    $this->postJson("/api/v1/admin/islands/{$live->id}/approve", [], $h)->assertStatus(409);
    $this->postJson("/api/v1/admin/islands/{$pending->id}/approve", [], $h)->assertOk()->assertJsonPath('data.status', 'live');
    Notification::assertSentTo($pending->host->user, IslandStatusChanged::class);

    $again = Island::factory()->create(['status' => 'pending']);
    $this->postJson("/api/v1/admin/islands/{$again->id}/reject", ['reason' => 'Ownership documents are unclear.'], $h)->assertOk()->assertJsonPath('data.status', 'rejected');

    $this->getJson('/api/v1/admin/hosts', $h)->assertJsonCount(1, 'data');
    $this->postJson("/api/v1/admin/hosts/{$applicant->id}/approve", [], $h)->assertOk();
    expect($applicant->user->fresh()->hasRole('host'))->toBeTrue();
    Notification::assertSentTo($applicant->user, HostApproved::class);
});

it('lets an admin list users and manage pages, banners and settings', function () {
    $h = tokenFor(apiUser('super_admin'));
    $u = User::factory()->create(['name' => 'Findable Person']);

    $this->getJson('/api/v1/admin/users?q=Findable', $h)->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/admin/users/{$u->id}", $h)->assertOk()->assertJsonPath('data.id', $u->id);

    $this->postJson('/api/v1/admin/pages', ['slug' => 'press', 'title' => 'Press', 'blocks' => [['type' => 'text', 'data' => ['text' => 'Hi']]]], $h)->assertCreated()->assertJsonPath('data.slug', 'press');
    $this->postJson('/api/v1/admin/pages', ['slug' => 'press', 'title' => 'Dup'], $h)->assertStatus(422);
    $this->putJson('/api/v1/admin/pages/'.Page::firstWhere('slug', 'press')->id, ['title' => 'Press room', 'is_published' => false], $h)->assertOk()->assertJsonPath('data.title', 'Press room');
    $this->getJson('/api/v1/admin/pages', $h)->assertJsonCount(6, 'data'); // press, "How to pay safely" and four country guide drafts, which migrations add
    $this->deleteJson('/api/v1/admin/pages/'.Page::firstWhere('slug', 'press')->id, [], $h)->assertNoContent();

    $bid = $this->postJson('/api/v1/admin/banners', ['title' => 'Sale', 'target_paths' => ['/buy']], $h)->assertCreated()->json('data.id');
    $this->putJson("/api/v1/admin/banners/{$bid}", ['is_active' => false], $h)->assertOk();
    $this->postJson('/api/v1/admin/banners', ['title' => 'Bad dates', 'starts_at' => '2030-01-02', 'ends_at' => '2030-01-01'], $h)->assertStatus(422);
    $this->deleteJson("/api/v1/admin/banners/{$bid}", [], $h)->assertNoContent();

    $this->getJson('/api/v1/admin/settings', $h)->assertOk()->assertJsonStructure(['data' => ['site_name', 'color_teal']]);
    $this->putJson('/api/v1/admin/settings', ['site_name' => 'Isle Co', 'color_teal' => '#ABCDEF', 'fx_rates' => ['USD' => 1, 'EUR' => 0.9]], $h)->assertOk()->assertJsonPath('data.site_name', 'Isle Co');
    $this->getJson('/api/v1/settings/public')->assertJsonPath('data.colors.teal', '#ABCDEF');
    $this->putJson('/api/v1/admin/settings', ['color_teal' => 'red', 'fx_rates' => ['USD' => -1]], $h)->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['color_teal']]]);
});

// ================= docs =================

it('serves interactive docs and an OpenAPI document, restricted in production', function () {
    $this->get('/docs/api')->assertOk();
    $spec = $this->getJson('/docs/api.json')->assertOk()->json();
    expect($spec['paths'])->toHaveKeys(['/v1/islands', '/v1/auth/login', '/v1/host/islands', '/v1/admin/settings'])->and($spec['info']['title'])->toBe('The Unique Island API');

    app()->detectEnvironment(fn () => 'production');
    $this->get('/docs/api')->assertForbidden();
    $this->actingAs(apiUser('admin'))->get('/docs/api')->assertOk();
});
