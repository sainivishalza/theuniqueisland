<?php

use App\Actions\Enquiries\SubmitEnquiry;
use App\Actions\Hosts\ReviewHostApplication;
use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IllegalStatusChange;
use App\Actions\Islands\IslandNotReady;
use App\Actions\Islands\SearchIslands;
use App\Actions\Islands\SubmitForReview;
use App\Actions\Reviews\ReviewEligibility;
use App\Actions\Reviews\ReviewNotAllowed;
use App\Actions\Reviews\SubmitReview;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Mail\EnquiryConfirmation;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\Page;
use App\Models\User;
use App\Notifications\HostApproved;
use App\Notifications\ListingSubmitted;
use App\Support\IslandVocab;
use Database\Seeders\CountrySeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function moduleAdmin(): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
}

// ================= SubmitEnquiry =================

it('saves an enquiry, mails host and admin once each and sends the visitor a receipt', function () {
    Mail::fake();
    $island = Island::factory()->create();

    $enquiry = app(SubmitEnquiry::class)($island, [
        'type' => 'buy', 'name' => 'Ana', 'email' => 'ana@example.test', 'message' => 'Is the title clean please?', 'cf-turnstile-response' => 'junk',
    ]);

    expect($enquiry->status)->toBe('new')->and($enquiry->exists)->toBeTrue()->and($enquiry->user_id)->toBeNull();
    Mail::assertQueued(EnquiryReceived::class, 2);
    Mail::assertQueued(EnquiryReceived::class, fn ($m) => $m->hasTo($island->host->user->email));
    Mail::assertQueued(EnquiryConfirmation::class, 1);
    Mail::assertQueued(EnquiryConfirmation::class, fn ($m) => $m->hasTo('ana@example.test'));
});

it('does not send a receipt to the host or admin when they enquire themselves, and links the signed-in user', function () {
    Mail::fake();
    $island = Island::factory()->create();
    $hostUser = $island->host->user;

    $enquiry = app(SubmitEnquiry::class)($island, ['type' => 'general', 'name' => 'Host', 'email' => $hostUser->email, 'message' => 'Testing my own listing'], $hostUser);

    expect($enquiry->user_id)->toBe($hostUser->id);
    Mail::assertNotQueued(EnquiryConfirmation::class);
});

it('renders the receipt without leaking the host address', function () {
    $enquiry = Enquiry::factory()->create(['name' => 'Ana', 'message' => 'A long question about the island and its title documents.']);

    $html = (new EnquiryConfirmation($enquiry))->render();

    expect($html)->toContain('Thank you, Ana')->toContain('never pay a deposit')->not->toContain($enquiry->island->host->user->email);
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
    expect(ReviewEligibility::NotEligible->httpStatus())->toBe(403)->and(ReviewEligibility::AlreadyReviewed->httpStatus())->toBe(409);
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
        expect(fn () => $status->reject($i))->toThrow(IllegalStatusChange::class);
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
        ->and(User::where('email', 'like', 'demo-%')->count())->toBe(0)->and(Page::where('kind', 'guide')->count())->toBe(3);
});

it('defines the project check scripts and a CI workflow that runs them', function () {
    $composer = json_decode(file_get_contents(base_path('composer.json')), true);
    expect($composer['scripts'])->toHaveKeys(['lint', 'fix', 'check'])->and($composer['require'])->not->toHaveKeys(['intervention/image', 'spatie/laravel-query-builder', 'lara-zeus/spatie-translatable']);

    $ci = file_get_contents(base_path('.github/workflows/ci.yml'));
    expect($ci)->toContain('php-version: \'8.4\'')->toContain('pint --test')->toContain('php artisan test')->toContain('composer audit')->toContain('npm audit')->toContain('git diff --exit-code -- public/build')->toContain('unittest discover');
});
