<?php

use App\Actions\Enquiries\SubmitEnquiry;
use App\Actions\Hosts\ReviewHostApplication;
use App\Actions\Islands\AttachIslandMedia;
use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IllegalStatusChange;
use App\Actions\Islands\IslandNotReady;
use App\Actions\Islands\SearchIslands;
use App\Actions\Islands\SubmitForReview;
use App\Actions\Reviews\ReviewEligibility;
use App\Actions\Reviews\ReviewNotAllowed;
use App\Actions\Reviews\SubmitReview;
use App\Filament\Resources\Islands\Pages\EditIsland;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Mail\EnquiryConfirmation;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Models\Review;
use App\Models\User;
use App\Notifications\HostApproved;
use App\Notifications\ListingSubmitted;
use App\Support\IslandVocab;
use Database\Seeders\CountrySeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function moduleAdmin(): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
}

// ================= SubmitEnquiry =================

it('saves an enquiry and mails host and admin once each, with no receipt to an anonymous address', function () {
    Mail::fake();
    $island = Island::factory()->create();

    $enquiry = app(SubmitEnquiry::class)($island, [
        'type' => 'buy', 'name' => 'Ana', 'email' => 'someone-else@example.test', 'message' => 'Is the title clean please?', 'cf-turnstile-response' => 'junk',
    ]);

    expect($enquiry->status)->toBe('new')->and($enquiry->exists)->toBeTrue()->and($enquiry->user_id)->toBeNull();
    Mail::assertQueued(EnquiryReceived::class, 2);
    Mail::assertQueued(EnquiryReceived::class, fn ($m) => $m->hasTo($island->host->user->email));
    // Anyone can type any address into the form, so the site never mails a stranger on their behalf.
    Mail::assertNotQueued(EnquiryConfirmation::class);
});

it('sends a receipt only to a signed-in person at the address on their own account (any letter case)', function () {
    Mail::fake();
    $island = Island::factory()->create();
    $user = User::factory()->create(['email' => 'Ana@Example.test']);

    app(SubmitEnquiry::class)($island, ['type' => 'general', 'name' => 'Ana', 'email' => 'ana@example.TEST', 'message' => 'Question about access'], $user);
    Mail::assertQueued(EnquiryConfirmation::class, 1);
    Mail::assertQueued(EnquiryConfirmation::class, fn ($m) => $m->hasTo('Ana@Example.test'));

    // Signed in, but typing someone else's address: no receipt to that address.
    Mail::fake();
    app(SubmitEnquiry::class)($island, ['type' => 'general', 'name' => 'Ana', 'email' => 'victim@example.test', 'message' => 'Question about access'], $user);
    Mail::assertNotQueued(EnquiryConfirmation::class);
});

it('does not send a receipt to the host or admin when they enquire themselves, and links the signed-in user', function () {
    Mail::fake();
    $island = Island::factory()->create();
    $hostUser = $island->host->user;

    $enquiry = app(SubmitEnquiry::class)($island, ['type' => 'general', 'name' => 'Host', 'email' => strtoupper($hostUser->email), 'message' => 'Testing my own listing'], $hostUser);

    expect($enquiry->user_id)->toBe($hostUser->id);
    Mail::assertNotQueued(EnquiryConfirmation::class);
});

it('renders the receipt without leaking the host address', function () {
    $enquiry = Enquiry::factory()->create(['name' => 'Ana', 'message' => 'A long question about the island and its title documents.']);

    $html = (new EnquiryConfirmation($enquiry))->render();

    expect($html)->toContain('Thank you, Ana')->toContain('never pay a deposit')->not->toContain($enquiry->island->host->user->email)
        ->not->toContain('A long question about the island'); // the visitor's text is not quoted back
});

// ================= reviews =================

it('answers who may review without side effects, then creates a pending review', function () {
    $island = Island::factory()->create();
    $user = User::factory()->create();
    $review = app(SubmitReview::class);

    expect($review->eligibility($island, $user))->toBe(ReviewEligibility::NotEligible);
    Enquiry::factory()->create(['island_id' => $island->id, 'email' => $user->email, 'status' => 'contacted']);
    expect($review->eligibility($island, $user))->toBe(ReviewEligibility::NotEligible);

    Enquiry::query()->update(['status' => 'completed']);
    expect($review->eligibility($island, $user))->toBe(ReviewEligibility::Allowed)->and($island->reviews()->count())->toBe(0);

    $created = $review($island, $user, ['rating' => 5, 'body' => 'Lovely']);
    expect($created->status)->toBe('pending')->and($review->eligibility($island, $user))->toBe(ReviewEligibility::AlreadyReviewed);
    expect(fn () => $review($island, $user, ['rating' => 1]))->toThrow(ReviewNotAllowed::class, 'already reviewed');
    expect(ReviewEligibility::NotEligible->allowed())->toBeFalse()->and(ReviewEligibility::Allowed->allowed())->toBeTrue();
});

// ================= island status =================

it('allows only the documented status changes', function () {
    $status = app(ChangeIslandStatus::class);
    $island = Island::factory()->create(['status' => 'live']);

    expect($status->host($island, 'pause')->status)->toBe('paused')->and($status->host($island, 'resume')->status)->toBe('live')->and($status->host($island, 'sold')->status)->toBe('sold');

    foreach ([['draft', 'pause'], ['pending', 'sold'], ['sold', 'resume'], ['live', 'resume'], ['paused', 'pause']] as [$from, $action]) {
        $i = Island::factory()->create(['status' => $from]);
        expect(fn () => $status->host($i, $action))->toThrow(IllegalStatusChange::class);
        expect($i->fresh()->status)->toBe($from);
    }
    expect(fn () => $status->host($island, 'explode'))->toThrow(IllegalStatusChange::class, 'Unknown action');
});

it('lets a listing go live only by approving a pending one', function () {
    $status = app(ChangeIslandStatus::class);
    $pending = Island::factory()->create(['status' => 'pending', 'published_at' => null]);

    expect($status->approve($pending)->status)->toBe('live')->and($pending->fresh()->published_at)->not->toBeNull();

    foreach (['draft', 'rejected', 'paused', 'sold', 'live'] as $from) {
        $i = Island::factory()->create(['status' => $from]);
        expect(fn () => $status->approve($i))->toThrow(IllegalStatusChange::class, 'Only pending');
        expect(fn () => $status->reject($i, 'Not a valid reason here'))->toThrow(IllegalStatusChange::class);
        expect($i->fresh()->status)->toBe($from);
    }
});

it('bulk approve in the admin skips listings that are not pending (it used to publish drafts)', function () {
    Notification::fake();
    $pending = Island::factory()->create(['status' => 'pending']);
    $draft = Island::factory()->create(['status' => 'draft']);
    $sold = Island::factory()->create(['status' => 'sold']);

    Livewire::actingAs(moduleAdmin())->test(ListIslands::class)
        ->callTableBulkAction('approve', [$pending, $draft, $sold])->assertNotified();

    expect($pending->fresh()->status)->toBe('live')->and($draft->fresh()->status)->toBe('draft')->and($sold->fresh()->status)->toBe('sold');
});

it('hides approve and reject for listings that are not pending in the admin table', function () {
    $live = Island::factory()->create(['status' => 'live']);

    Livewire::actingAs(moduleAdmin())->test(ListIslands::class)->assertTableActionHidden('approve', $live)->assertTableActionHidden('reject', $live);
});

// ================= submit for review =================

function readyDraft(Host $host): Island
{
    $island = Island::factory()->create([
        'host_id' => $host->id, 'status' => 'draft', 'listing_type' => 'sale', 'sale_price' => 100000, 'slug' => 'untitled-island-abc12',
        'title' => ['en' => 'Pearl Cay'], 'description' => ['en' => str_repeat('Quiet and green. ', 10)],
    ]);
    foreach (range(1, 5) as $i) {
        $island->addMedia(UploadedFile::fake()->image("p{$i}.jpg", 800, 600))->withCustomProperties(['alt' => 'x'])->toMediaCollection('photos');
    }

    return $island;
}

it('submits a ready draft, fixes the placeholder slug and emails every admin', function () {
    Notification::fake();
    $admin = moduleAdmin();
    $superAdmin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
    $island = readyDraft(Host::factory()->create(['status' => 'approved']));

    $submitted = app(SubmitForReview::class)($island);

    expect($submitted->status)->toBe('pending')->and($submitted->slug)->toStartWith('pearl-cay-');
    Notification::assertSentTo([$admin, $superAdmin], ListingSubmitted::class);
});

it('refuses to submit incomplete listings or ones that are not drafts', function () {
    Notification::fake();
    $incomplete = Island::factory()->create(['status' => 'draft', 'title' => ['en' => 'Untitled island'], 'description' => ['en' => ''], 'lat' => null, 'area_ha' => null]);

    try {
        app(SubmitForReview::class)($incomplete);
        $this->fail('expected IslandNotReady');
    } catch (IslandNotReady $e) {
        expect($e->problems)->not->toBeEmpty()->and(implode(' ', $e->problems))->toContain('photos');
    }
    expect($incomplete->fresh()->status)->toBe('draft');

    foreach (['live', 'pending', 'paused', 'sold'] as $status) {
        expect(fn () => app(SubmitForReview::class)(Island::factory()->create(['status' => $status])))->toThrow(IllegalStatusChange::class);
    }
    Notification::assertNothingSent();
});

// ================= host applications =================

it('approves a host once (role, verification, one email) and rejects without touching the role of others', function () {
    Notification::fake();
    $host = Host::factory()->create(['status' => 'pending', 'verified_at' => null]);
    $applications = app(ReviewHostApplication::class);

    $applications->approve($host);
    $applications->approve($host->fresh()); // idempotent: no second email

    expect($host->fresh()->status)->toBe('approved')->and($host->fresh()->verified_at)->not->toBeNull()->and($host->user->fresh()->hasRole('host'))->toBeTrue();
    Notification::assertSentToTimes($host->user, HostApproved::class, 1);

    $other = Host::factory()->create(['status' => 'pending']);
    $applications->reject($other);
    expect($other->fresh()->status)->toBe('rejected')->and($other->user->fresh()->hasRole('host'))->toBeFalse();
});

// ================= shared vocabulary and search rules =================

it('uses one vocabulary for forms, validation and filters', function () {
    expect(array_keys(IslandVocab::ISLAND_TYPES))->toBe(['ocean', 'lake', 'river', 'atoll', 'coastal']);

    $rules = SearchIslands::rules();
    expect($rules)->toHaveKeys(['listing', 'q', 'country', 'island_type', 'ownership_type', 'amenities.*', 'sort']);

    // Website and API reject the same bad value, because they validate with the same rules.
    $this->get('/islands?island_type=volcano')->assertSessionHasErrors('island_type');
    $this->getJson('/api/v1/islands?island_type=volcano')->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['island_type']]]);
    $this->getJson('/api/v1/islands?amenities[]=teleporter')->assertStatus(422);
    $this->getJson('/api/v1/islands?amenities[]=solar&island_type=ocean&sort=newest')->assertOk();
});

// ================= not indexed =================

it('marks private and utility pages noindex but keeps public pages indexable', function () {
    foreach (['/login', '/register', '/forgot-password', '/compare', '/api/v1/countries', '/admin/login'] as $url) {
        $r = $this->get($url);
        expect($r->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow', $url);
    }
    foreach (['/login', '/compare'] as $url) {
        $this->get($url)->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
    foreach (['/', '/islands', '/buy', '/host/become', '/faq', '/guides', '/hosts'] as $url) {
        $r = $this->get($url);
        expect($r->headers->has('X-Robots-Tag'))->toBeFalse($url);
        $r->assertDontSee('content="noindex', false);
    }
    $this->actingAs(User::factory()->create())->get('/account')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

// ================= error pages, icons, scripts =================

it('serves standalone branded error pages that need no database', function () {
    foreach ([403 => 'cannot open', 419 => 'expired', 429 => 'Too many', 500 => 'went wrong', 503 => 'Back in a moment'] as $code => $text) {
        $html = view("errors.{$code}")->render();
        expect($html)->toContain('<html lang="en">')->toContain($text)->toContain('Back to the home page')->toContain('noindex')->not->toContain('@vite')->not->toContain('/build/');
    }
});

it('ships an icon and a web manifest and links them', function () {
    expect(file_exists(public_path('favicon.svg')))->toBeTrue();
    $manifest = json_decode(file_get_contents(public_path('site.webmanifest')), true);
    expect($manifest['name'])->toBe('The Unique Island')->and($manifest['theme_color'])->toBe('#0B1D2A');

    $this->get('/')->assertSee('href="/favicon.svg"', false)->assertSee('rel="manifest" href="/site.webmanifest"', false)->assertSee('name="theme-color"', false);
});

it('has a production seeder that adds no demo data', function () {
    $this->seed(ProductionSeeder::class);

    expect(User::where('email', 'admin@theuniqueisland.com')->exists())->toBeTrue()->and(Island::count())->toBe(0)
        ->and(User::where('email', 'like', 'demo-%')->count())->toBe(0)->and(Page::where('kind', 'guide')->count())->toBe(8); // three seeded guides, "How to pay safely" and four country guide drafts, which migrations add
});

it('defines the project check scripts and a CI workflow that runs them', function () {
    $composer = json_decode(file_get_contents(base_path('composer.json')), true);
    expect($composer['scripts'])->toHaveKeys(['lint', 'fix', 'check'])->and($composer['require'])->not->toHaveKeys(['intervention/image', 'spatie/laravel-query-builder', 'lara-zeus/spatie-translatable']);

    $ci = file_get_contents(base_path('.github/workflows/ci.yml'));
    expect($ci)->toContain('php-version: \'8.5\'')->toContain('pint --test')->toContain('php artisan test')->toContain('composer audit')->toContain('npm audit')->toContain('git diff --exit-code -- public/build')->toContain('unittest discover');
});

// ================= review fixes =================

it('maps domain refusals to HTTP statuses in one place (409 and 403) for the website and the API', function () {
    $island = Island::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('reviews.store', $island->slug), ['rating' => 5])->assertForbidden();

    Enquiry::factory()->create(['island_id' => $island->id, 'user_id' => $user->id, 'status' => 'completed']);
    $this->actingAs($user)->post(route('reviews.store', $island->slug), ['rating' => 5])->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('reviews.store', $island->slug), ['rating' => 4])->assertStatus(409);

    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
    $live = Island::factory()->create(['status' => 'live']);
    $this->actingAs($admin)->postJson("/api/v1/admin/islands/{$live->id}/approve")->assertStatus(409)->assertJsonPath('error.code', 'conflict');
});

it('no longer lets an admin set a listing live by editing the Status field', function () {
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
    $draft = Island::factory()->create(['status' => 'draft', 'expires_at' => null]);

    Livewire::actingAs($admin)->test(EditIsland::class, ['record' => $draft->getRouteKey()])
        ->fillForm(['status' => 'live'])->call('save');

    expect($draft->fresh()->status)->toBe('draft');
});

it('changes status from the admin through the same rules as hosts', function () {
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
    $live = Island::factory()->create(['status' => 'live']);
    $draft = Island::factory()->create(['status' => 'draft']);

    $page = Livewire::actingAs($admin)->test(ListIslands::class);
    $page->callTableAction('change_status', $live, ['action' => 'pause']);
    expect($live->fresh()->status)->toBe('paused');
    $page->assertTableActionHidden('change_status', $draft);
});

it('limits an island to 40 photos and 15 documents in total and requires alt text for photos', function () {
    $island = Island::factory()->create();
    $attach = app(AttachIslandMedia::class);

    $totals = $attach($island, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')], 'Beach', [UploadedFile::fake()->create('deed.pdf', 50, 'application/pdf')]);
    expect($totals)->toBe(['photos' => 2, 'documents' => 1])->and($island->getMedia('photos')->first()->getCustomProperty('alt'))->toBe('Beach');

    $many = collect(range(1, 39))->map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 50, 50))->all();
    expect(fn () => $attach($island, $many, 'x'))->toThrow(ValidationException::class, 'at most 40 photos');
    expect($island->media()->where('collection_name', 'photos')->count())->toBe(2); // nothing was added by the refused call

    $docs = collect(range(1, 15))->map(fn ($i) => UploadedFile::fake()->create("d{$i}.pdf", 10, 'application/pdf'))->all();
    expect(fn () => $attach($island, [], null, $docs))->toThrow(ValidationException::class, 'at most 15 documents');

    $rules = AttachIslandMedia::rules();
    expect(Validator::make(['photos' => [UploadedFile::fake()->image('a.jpg')]], $rules)->errors()->keys())->toContain('alt');
    expect(Validator::make(['photos' => [UploadedFile::fake()->create('virus.exe', 10)], 'alt' => 'x'], $rules)->errors()->keys())->toContain('photos.0');
});

it('exports only my data and deletes my account through the API (password required, tokens revoked)', function () {
    $user = User::factory()->create(['name' => 'Api Person']);
    $other = User::factory()->create();
    $island = Island::factory()->create();
    Enquiry::factory()->create(['user_id' => $user->id, 'island_id' => $island->id, 'message' => 'My API question text']);
    Enquiry::factory()->create(['user_id' => $other->id, 'island_id' => $island->id, 'message' => 'Their API question text']);
    $headers = ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken];

    $this->getJson('/api/v1/me/export')->assertUnauthorized();
    $export = $this->getJson('/api/v1/me/export', $headers)->assertOk()->assertJsonPath('data.profile.name', 'Api Person');
    expect(json_encode($export->json()))->toContain('My API question text')->not->toContain('Their API question text')->not->toContain('password')->not->toContain('token');
    expect($export->headers->get('Cache-Control'))->toContain('no-store');

    app('auth')->forgetGuards();
    $this->deleteJson('/api/v1/me', [], $headers)->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['password']]]);
    $this->deleteJson('/api/v1/me', ['password' => 'wrong'], $headers)->assertStatus(422);
    expect(User::find($user->id))->not->toBeNull();

    $this->deleteJson('/api/v1/me', ['password' => 'password'], $headers)->assertNoContent();
    expect(User::find($user->id))->toBeNull()->and(DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count())->toBe(0)
        ->and(Enquiry::where('message', 'My API question text')->first()->user_id)->toBeNull();
});

it('deletes a host with their listings through the account API', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $island = Island::factory()->create(['host_id' => $host->id]);
    $headers = ['Authorization' => 'Bearer '.$host->user->createToken('t')->plainTextToken];

    $this->deleteJson('/api/v1/me', ['password' => 'password'], $headers)->assertNoContent();

    expect(Host::find($host->id))->toBeNull()->and(Island::find($island->id))->toBeNull();
});

it('renews only inside the renewal window, and will not resume a listing past its date', function () {
    $status = app(ChangeIslandStatus::class);
    $far = Island::factory()->create(['status' => 'live', 'expires_at' => now()->addDays(300)]);
    $soon = Island::factory()->create(['status' => 'live', 'expires_at' => now()->addDays(10)]);
    $pausedPast = Island::factory()->create(['status' => 'paused', 'expires_at' => now()->subDay()]);
    $pausedOk = Island::factory()->create(['status' => 'paused', 'expires_at' => now()->addMonths(3)]);

    expect(fn () => $status->host($far, 'renew'))->toThrow(IllegalStatusChange::class, 'not close enough');
    expect($status->hostActionsFor($far))->not->toHaveKey('renew')->and($status->hostActionsFor($soon))->toHaveKey('renew');
    $status->host($soon, 'renew');

    expect(fn () => $status->host($pausedPast, 'resume'))->toThrow(IllegalStatusChange::class, 'Renew it instead');
    expect($status->hostActionsFor($pausedPast))->not->toHaveKey('resume')->and($status->hostActionsFor($pausedOk))->toHaveKey('resume');
    expect($status->host($pausedOk, 'resume')->status)->toBe('live');

    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $mine = Island::factory()->create(['host_id' => $host->id, 'status' => 'live', 'expires_at' => now()->addDays(300)]);
    $headers = ['Authorization' => 'Bearer '.$host->user->createToken('t')->plainTextToken];
    $this->postJson("/api/v1/host/islands/{$mine->id}/status", ['action' => 'renew'], $headers)->assertStatus(409)->assertJsonPath('error.code', 'conflict');
});

it('expires and warns more listings than one batch holds (the job must not skip rows)', function () {
    Notification::fake();
    Island::factory()->count(230)->create(['status' => 'live', 'expires_at' => now()->subHour()]);
    Island::factory()->count(210)->create(['status' => 'live', 'expires_at' => now()->addDays(3)]);

    $this->artisan('islands:expire')->expectsOutputToContain('Expired 230, warned 210')->assertSuccessful();

    expect(Island::where('status', 'expired')->count())->toBe(230)->and(Island::where('status', 'live')->whereNotNull('expiry_warned_at')->count())->toBe(210)
        ->and(Island::where('status', 'live')->whereNull('expiry_warned_at')->count())->toBe(0);
});

it('shows ratings on host profile, favourites and island grid blocks too', function () {
    $island = Island::factory()->create(['title' => ['en' => 'Starry Cay'], 'is_featured' => true]);
    Review::create(['island_id' => $island->id, 'user_id' => User::factory()->create()->id, 'rating' => 5, 'status' => 'approved']);
    $user = User::factory()->create();
    $user->favourites()->attach($island->id);
    Page::create(['slug' => 'picks', 'title' => ['en' => 'Picks'], 'kind' => 'page', 'is_published' => true, 'blocks' => [['type' => 'island_grid', 'data' => ['title' => 'Picks', 'count' => 3, 'featured_only' => true]]]]);

    $this->get(route('hosts.show', $island->host))->assertSee('★ 5.0 (1)', false);
    $this->actingAs($user)->get('/account/favourites')->assertSee('★ 5.0 (1)', false);
    $this->get('/picks')->assertSee('★ 5.0 (1)', false);
});

it('does not track the generated sitemap in git', function () {
    expect(str_replace("\r", '', file_get_contents(base_path('.gitignore'))))->toContain('/public/sitemap.xml');
});
