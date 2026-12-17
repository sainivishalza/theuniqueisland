<?php

use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IllegalStatusChange;
use App\Actions\Islands\UpdateIslandDetails;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Widgets\EnquiriesChart;
use App\Filament\Widgets\ListingsByStatusChart;
use App\Filament\Widgets\SiteOverview;
use App\Filament\Widgets\WaitingForReview;
use App\Mail\NewsletterConfirmation;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\IslandStatusChanged;
use App\Notifications\ListingSubmitted;
use App\Support\HealthCheck;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function launchAdmin(): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
}

// ================= health =================

it('reports healthy with 200 and no secrets, never cached or indexed', function () {
    $r = $this->getJson('/health')->assertOk()->assertJsonPath('status', 'ok')->assertJsonStructure(['status', 'ok', 'checks' => ['database' => ['ok', 'detail'], 'cache', 'storage', 'scheduler', 'queue']]);

    expect($r->headers->get('Cache-Control'))->toContain('no-store')->and($r->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');
    expect(json_encode($r->json()))->not->toContain(base_path())->not->toContain(config('database.connections.sqlite.database') ?? 'x-none');
});

it('goes red with 503 when the cron heartbeat stops, and green again when it returns', function () {
    Cache::put(HealthCheck::HEARTBEAT_KEY, now()->subMinutes(30)->timestamp);
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('status', 'degraded')->assertJsonPath('checks.scheduler.ok', false)->assertJsonPath('checks.database.ok', true);

    Cache::put(HealthCheck::HEARTBEAT_KEY, now()->timestamp);
    $this->getJson('/health')->assertOk()->assertJsonPath('checks.scheduler.ok', true);
});

it('treats a missing heartbeat as fine locally but as a failure in production', function () {
    $this->getJson('/health')->assertOk()->assertJsonPath('checks.scheduler.detail', 'no heartbeat recorded yet');

    app()->detectEnvironment(fn () => 'production');
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.scheduler.ok', false);
});

it('flags jobs stuck in the queue and a cache or database that cannot be used', function () {
    config(['queue.default' => 'database']);
    DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subHour()->timestamp, 'created_at' => now()->subHour()->timestamp]);

    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.queue.ok', false)->assertJsonPath('checks.queue.detail', fn ($d) => str_contains($d, 'worker'));

    DB::table('jobs')->delete();
    expect((new HealthCheck)->run()['ok'])->toBeTrue();

    DB::statement('drop table failed_jobs'); // a broken table must not crash the endpoint
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.queue.detail', 'error while checking');
});

it('schedules the heartbeat every minute', function () {
    $names = collect(app(Schedule::class)->events())->map(fn ($e) => $e->description)->filter()->all();

    expect($names)->toContain('heartbeat');
});

// ================= dashboard widgets =================

it('shows live counts, pending work and subscribers on the admin dashboard', function () {
    $live = Island::factory()->count(3)->create(['status' => 'live']);
    Island::factory()->count(2)->create(['status' => 'pending']);
    Island::factory()->create(['status' => 'draft']);
    Host::factory()->create(['status' => 'pending']);
    Enquiry::factory()->count(4)->create(['island_id' => $live[0]->id, 'created_at' => now()->subDays(2)]);
    Enquiry::factory()->create(['island_id' => $live[0]->id, 'created_at' => now()->subDays(20)]);
    NewsletterSubscriber::create(['email' => 'a@example.test', 'confirmed_at' => now()]);
    NewsletterSubscriber::create(['email' => 'b@example.test']);
    NewsletterSubscriber::create(['email' => 'c@example.test', 'confirmed_at' => now(), 'unsubscribed_at' => now()]);

    Livewire::actingAs(launchAdmin())->test(SiteOverview::class)->assertOk()
        ->assertSee('Live listings')->assertSee('Waiting for review')->assertSee('Host applications')->assertSee('Enquiries, last 7 days')
        ->assertSeeInOrder(['Live listings', '3'])->assertSeeInOrder(['Waiting for review', '2'])->assertSeeInOrder(['Enquiries, last 7 days', '4'])->assertSeeInOrder(['Newsletter subscribers', '1']);
});

it('charts thirty days of enquiries and listings by status', function () {
    $live = Island::factory()->count(2)->create(['status' => 'live']);
    Island::factory()->create(['status' => 'rejected']);
    Enquiry::factory()->count(2)->create(['island_id' => $live[0]->id, 'created_at' => now()->subDays(3)]);
    Enquiry::factory()->create(['island_id' => $live[0]->id, 'created_at' => now()]);
    Enquiry::factory()->create(['island_id' => $live[0]->id, 'created_at' => now()->subDays(45)]); // outside the window
    $admin = launchAdmin();

    $chart = Livewire::actingAs($admin)->test(EnquiriesChart::class)->assertOk();
    $data = (fn () => $this->getData())->call($chart->instance());
    expect($data['labels'])->toHaveCount(30)->and($data['datasets'][0]['data'])->toHaveCount(30)->and(array_sum($data['datasets'][0]['data']))->toBe(3)
        ->and(end($data['datasets'][0]['data']))->toBe(1);

    $status = Livewire::actingAs($admin)->test(ListingsByStatusChart::class)->assertOk();
    $sd = (fn () => $this->getData())->call($status->instance());
    expect($sd['labels'])->toBe(['Live', 'Rejected'])->and($sd['datasets'][0]['data'])->toBe([2, 1]);
});

it('lists the listings waiting for review, oldest first, and links to review them', function () {
    $old = Island::factory()->create(['status' => 'pending', 'title' => ['en' => 'Oldest Cay'], 'updated_at' => now()->subDays(5)]);
    $new = Island::factory()->create(['status' => 'pending', 'title' => ['en' => 'Newest Cay'], 'updated_at' => now()->subHour()]);
    $live = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Live Cay']]);

    Livewire::actingAs(launchAdmin())->test(WaitingForReview::class)->assertCanSeeTableRecords([$old, $new], inOrder: true)->assertCanNotSeeTableRecords([$live]);
    $this->actingAs(launchAdmin())->get('/admin')->assertOk()->assertSeeLivewire(SiteOverview::class)->assertSeeLivewire(WaitingForReview::class);
});

// ================= rejection reason =================

it('requires a reason to reject, stores it, shows it to the host and clears it on approval', function () {
    Notification::fake();
    $status = app(ChangeIslandStatus::class);
    $island = Island::factory()->create(['status' => 'pending']);

    expect(fn () => $status->reject($island, '  no '))->toThrow(IllegalStatusChange::class, 'reason');
    expect($island->fresh()->status)->toBe('pending');

    $status->reject($island, 'The title document is unreadable.');
    expect($island->fresh()->status)->toBe('rejected')->and($island->fresh()->rejection_reason)->toBe('The title document is unreadable.');
    Notification::assertSentTo($island->host->user, IslandStatusChanged::class, function ($n, $channels) use ($island) {
        return str_contains($n->toMail($island->host->user)->render(), 'The title document is unreadable.');
    });

    $this->actingAs($island->host->user)->get(route('host.dashboard'))->assertRedirect(); // not an approved host in this fixture
    $island->host->update(['status' => 'approved']);
    $island->host->user->assignRole('host');
    $this->actingAs($island->host->user)->get(route('host.dashboard'))->assertOk()->assertSee('Reason: The title document is unreadable.');

    $island->update(['status' => 'pending']);
    $status->approve($island);
    expect($island->fresh()->rejection_reason)->toBeNull();
});

it('asks for the reason in the admin (single and bulk) and in the API', function () {
    Notification::fake();
    $admin = launchAdmin();
    $one = Island::factory()->create(['status' => 'pending']);
    $two = Island::factory()->create(['status' => 'pending']);
    $three = Island::factory()->create(['status' => 'pending']);
    $draft = Island::factory()->create(['status' => 'draft']);

    Livewire::actingAs($admin)->test(ListIslands::class)->callTableAction('reject', $one, ['reason' => ''])->assertHasTableActionErrors(['reason' => 'required']);
    expect($one->fresh()->status)->toBe('pending');

    Livewire::actingAs($admin)->test(ListIslands::class)->callTableAction('reject', $one, ['reason' => 'Photos do not show the island.'])->assertHasNoTableActionErrors();
    expect($one->fresh()->status)->toBe('rejected')->and($one->fresh()->rejection_reason)->toBe('Photos do not show the island.');

    Livewire::actingAs($admin)->test(ListIslands::class)->callTableBulkAction('reject', [$two, $draft], ['reason' => 'Incomplete listing details.']);
    expect($two->fresh()->rejection_reason)->toBe('Incomplete listing details.')->and($draft->fresh()->status)->toBe('draft');

    $headers = ['Authorization' => 'Bearer '.$admin->createToken('t')->plainTextToken];
    $this->postJson("/api/v1/admin/islands/{$three->id}/reject", [], $headers)->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['reason']]]);
    $this->postJson("/api/v1/admin/islands/{$three->id}/reject", ['reason' => 'Ownership unclear.'], $headers)->assertOk()->assertJsonPath('data.status', 'rejected');
    expect($three->fresh()->rejection_reason)->toBe('Ownership unclear.');
});

// ================= re-review on ownership-critical edits =================

it('lets a live listing keep its price and text edits but sends ownership changes back to review', function () {
    Notification::fake();
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
    $update = app(UpdateIslandDetails::class);
    $island = Island::factory()->create(['status' => 'live', 'sale_price' => 100000, 'ownership_type' => 'freehold', 'area_ha' => 12.5, 'lat' => 10.5, 'lng' => 119.2, 'lease_years' => null]);

    // Harmless edits and unchanged values (different formatting of the same number) stay live.
    $update($island, ['sale_price' => 90000, 'description' => ['en' => 'Better text'], 'amenities' => ['solar'], 'area_ha' => '12.50', 'lat' => '10.5000000']);
    expect($island->fresh()->status)->toBe('live')->and((float) $island->fresh()->sale_price)->toBe(90000.0);
    Notification::assertNothingSent();

    // Ownership-critical edit: hidden until approved again.
    $update($island->fresh(), ['ownership_type' => 'tax_declaration']);
    expect($island->fresh()->status)->toBe('pending')->and($island->fresh()->ownership_type)->toBe('tax_declaration');
    Notification::assertSentTo($admin, ListingSubmitted::class, fn (ListingSubmitted $n) => str_contains($n->note, 'ownership_type'));
    $this->get('/island/'.$island->slug)->assertNotFound();
});

it('treats every ownership-critical field the same way, for paused listings too, but never drafts or rejected ones', function () {
    Notification::fake();
    $update = app(UpdateIslandDetails::class);

    foreach (['ownership_type' => 'leasehold', 'lease_years' => 30, 'country_code' => 'FJ', 'lat' => 1.25, 'lng' => 2.5, 'area_ha' => 99, 'listing_type' => 'rent'] as $field => $value) {
        $live = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'ownership_type' => 'freehold', 'listing_type' => 'sale', 'lease_years' => null, 'area_ha' => 5, 'lat' => 10, 'lng' => 11]);
        $update($live, [$field => $value]);
        expect($live->fresh()->status)->toBe('pending', $field);
    }

    $paused = Island::factory()->create(['status' => 'paused', 'ownership_type' => 'freehold']);
    $update($paused, ['ownership_type' => 'other']);
    expect($paused->fresh()->status)->toBe('pending');

    foreach (['draft', 'rejected', 'pending'] as $status) {
        $i = Island::factory()->create(['status' => $status, 'ownership_type' => 'freehold']);
        $update($i, ['ownership_type' => 'other']);
        expect($i->fresh()->status)->toBe($status);
    }
});

it('tells the host when an edit in the wizard or the API took a listing offline', function () {
    Notification::fake();
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live', 'ownership_type' => 'freehold', 'island_type' => 'ocean', 'area_ha' => 10]);

    $this->actingAs($host->user)->post(route('host.islands.wizard.save', [$island, 2]), ['area_ha' => 10, 'island_type' => 'ocean', 'ownership_type' => 'leasehold', 'lease_years' => 25])
        ->assertRedirect()->assertSessionHas('status', fn ($m) => str_contains($m, 'back in review'));
    expect($island->fresh()->status)->toBe('pending');

    $island2 = Island::factory()->create(['host_id' => $host->id, 'status' => 'live', 'area_ha' => 10]);
    $headers = ['Authorization' => 'Bearer '.$host->user->createToken('t')->plainTextToken];
    $this->putJson("/api/v1/host/islands/{$island2->id}", ['area_ha' => 11], $headers)->assertOk()->assertJsonPath('data.status', 'pending');
    $this->putJson("/api/v1/host/islands/{$island2->id}", ['tagline' => 'Nice view'], $headers)->assertOk();
});

// ================= newsletter =================

it('subscribes with double opt-in and gives the same answer for every address', function () {
    Mail::fake();

    $first = $this->post('/newsletter', ['email' => '  New.Person@Example.TEST '])->assertRedirect()->assertSessionHas('status');
    $sub = NewsletterSubscriber::firstOrFail();
    expect($sub->email)->toBe('new.person@example.test')->and($sub->confirmed_at)->toBeNull()->and($sub->isActive())->toBeFalse();
    Mail::assertQueued(NewsletterConfirmation::class, fn ($m) => $m->hasTo('new.person@example.test'));

    // A second submit within the cooldown sends nothing more.
    $this->post('/newsletter', ['email' => 'new.person@example.test'])->assertSessionHas('status', session('status'));
    Mail::assertQueued(NewsletterConfirmation::class, 1);

    // An already confirmed address gets no mail and the same message.
    $sub->update(['confirmed_at' => now()]);
    Cache::flush();
    $again = $this->post('/newsletter', ['email' => 'new.person@example.test']);
    expect($again->getSession()->get('status'))->toBe($first->getSession()->get('status'));
    Mail::assertQueued(NewsletterConfirmation::class, 1);

    $this->post('/newsletter', ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    $this->post('/newsletter', [])->assertSessionHasErrors('email');
});

it('confirms and unsubscribes only through signed links', function () {
    $sub = NewsletterSubscriber::create(['email' => 'link@example.test']);

    $this->get("/newsletter/confirm/{$sub->id}")->assertForbidden();
    $this->get("/newsletter/unsubscribe/{$sub->id}")->assertForbidden();
    expect($sub->fresh()->confirmed_at)->toBeNull();

    $this->get($sub->confirmUrl())->assertOk()->assertSee('You are subscribed');
    expect($sub->fresh()->isActive())->toBeTrue();

    $this->get($sub->unsubscribeUrl())->assertOk()->assertSee('You are unsubscribed');
    expect($sub->fresh()->isActive())->toBeFalse()->and($sub->fresh()->unsubscribed_at)->not->toBeNull();

    $this->travel(10)->days();
    $this->get($sub->unsubscribeUrl())->assertOk(); // the unsubscribe link never expires
    $expired = URL::temporarySignedRoute('newsletter.confirm', now()->subDay(), ['subscriber' => $sub->id]);
    $this->get($expired)->assertForbidden();
});

it('shows the signup form in the footer and mentions it in the privacy page', function () {
    $this->get('/')->assertSee('action="'.route('newsletter.subscribe').'"', false)->assertSee('Subscribe');
    $this->get('/privacy')->assertSee('Newsletter')->assertSee('confirmation link');
});

it('lets an admin see, export and erase subscribers', function () {
    NewsletterSubscriber::create(['email' => 'active@example.test', 'confirmed_at' => now()]);
    $pending = NewsletterSubscriber::create(['email' => 'pending@example.test']);
    NewsletterSubscriber::create(['email' => 'gone@example.test', 'confirmed_at' => now(), 'unsubscribed_at' => now()]);

    $page = Livewire::actingAs(launchAdmin())->test(ListNewsletterSubscribers::class)->assertOk();
    $page->assertCanSeeTableRecords(NewsletterSubscriber::all());
    $page->filterTable('active', true)->assertCanSeeTableRecords(NewsletterSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->get())->assertCanNotSeeTableRecords([$pending]);
    $page->callAction(TestAction::make('export')->table())->assertFileDownloaded('newsletter-'.now()->format('Ymd').'.csv');

    Livewire::actingAs(launchAdmin())->test(ListNewsletterSubscribers::class)->callTableBulkAction('delete', [$pending]);
    expect(NewsletterSubscriber::where('email', 'pending@example.test')->exists())->toBeFalse();
});
