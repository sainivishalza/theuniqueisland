<?php

use App\Actions\Islands\UpdateIslandDetails;
use App\Actions\Newsletter\SendNewsletter;
use App\Filament\Pages\ManageSite;
use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\ApiKeys\ApiKeyResource;
use App\Filament\Resources\Hosts\HostResource;
use App\Filament\Resources\Islands\IslandResource;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\NewsletterCampaigns\NewsletterCampaignResource;
use App\Filament\Resources\NewsletterCampaigns\Pages\ListNewsletterCampaigns;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Mail\NewsletterMessage;
use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Models\Island;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\ListingSubmitted;
use App\Settings\SiteSettings;
use App\Support\Currency;
use App\Support\ExchangeRates;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function staff(string $role): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole($role));
}

function feed(array $rates, string $result = 'success'): void
{
    Http::swap(new Factory); // forget earlier fakes: the first matching one would win
    Http::fake([ExchangeRates::URL => Http::response(['result' => $result, 'rates' => $rates])]);
}

// ---------- exchange rates ----------

it('updates the currency table from the feed and records when', function () {
    feed(['EUR' => 0.9, 'GBP' => 0.8, 'PHP' => 57.5, 'INR' => 84.123456, 'AED' => 3.6725, 'AUD' => 1.5, 'JPY' => 150]);

    $this->artisan('rates:update')->expectsOutputToContain('Rates updated')->assertSuccessful();

    $site = app(SiteSettings::class);
    expect($site->fx_rates['EUR'])->toBe(0.9)->and($site->fx_rates['INR'])->toBe(84.1235)->and($site->fx_rates['USD'])->toBe(1.0)->and($site->fx_rates)->not->toHaveKey('JPY');
    expect($site->fx_updated_at)->not->toBeNull();
    expect(Currency::convert(100.0, 'USD', 'EUR'))->toBe(90.0);
});

it('keeps the old rates when the feed is wrong, incomplete, down, or implausible', function () {
    $before = app(SiteSettings::class)->fx_rates;
    $ok = ['EUR' => 0.92, 'GBP' => 0.79, 'PHP' => 56.0, 'INR' => 83.0, 'AED' => 3.67, 'AUD' => 1.52];

    feed($ok, 'error');
    expect(app(ExchangeRates::class)->refresh()['ok'])->toBeFalse();

    feed(array_diff_key($ok, ['PHP' => 1]));
    expect(app(ExchangeRates::class)->refresh()['message'])->toContain('PHP');

    feed(['PHP' => 1.0] + $ok); // PHP suddenly worth 56 times less: nonsense
    expect(app(ExchangeRates::class)->refresh()['message'])->toContain('moved more than 50%');

    feed(['PHP' => -3] + $ok);
    expect(app(ExchangeRates::class)->refresh()['ok'])->toBeFalse();

    Http::swap(new Factory);
    Http::fake([ExchangeRates::URL => fn () => throw new Exception('offline')]);
    expect(app(ExchangeRates::class)->refresh()['message'])->toContain('Could not reach');

    Http::swap(new Factory);
    Http::fake([ExchangeRates::URL => Http::response('nope', 500)]);
    expect(app(ExchangeRates::class)->refresh()['ok'])->toBeFalse();

    expect(app(SiteSettings::class)->fx_rates)->toBe($before)->and(app(SiteSettings::class)->fx_updated_at)->toBeNull();
    $this->artisan('rates:update')->assertFailed();
});

it('credits the rate feed in the footer', function () {
    $this->get('/')->assertSee('Exchange rates by ExchangeRate-API');
});

// ---------- newsletter sending ----------

it('sends only to confirmed subscribers who have not unsubscribed, each with their own unsubscribe link', function () {
    Mail::fake();
    $a = NewsletterSubscriber::create(['email' => 'a@example.test', 'confirmed_at' => now()]);
    NewsletterSubscriber::create(['email' => 'b@example.test', 'confirmed_at' => now()]);
    NewsletterSubscriber::create(['email' => 'pending@example.test']);
    NewsletterSubscriber::create(['email' => 'gone@example.test', 'confirmed_at' => now(), 'unsubscribed_at' => now()]);
    $admin = staff('admin');

    $campaign = app(SendNewsletter::class)('March news', 'Hello **islanders**', $admin);

    expect($campaign->recipients_count)->toBe(2)->and($campaign->sent_at)->not->toBeNull()->and($campaign->sent_by)->toBe($admin->id);
    Mail::assertQueued(NewsletterMessage::class, 2);
    Mail::assertQueued(NewsletterMessage::class, fn ($m) => $m->hasTo('a@example.test') && $m->unsubscribeUrl === $a->unsubscribeUrl());
    Mail::assertNotQueued(NewsletterMessage::class, fn ($m) => $m->hasTo('pending@example.test') || $m->hasTo('gone@example.test'));
});

it('renders the Markdown safely and puts the unsubscribe link in the body and the headers', function () {
    $mail = new NewsletterMessage('Subject', "Hello **you**\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))", 'https://example.test/unsub?signature=x');

    $html = (string) $mail->render();

    expect($html)->toMatch('/<strong[^>]*>you<\/strong>/')->toContain('https://example.test/unsub?signature=x')->not->toContain('<script')->not->toContain('javascript:');
    expect($mail->headers()->text['List-Unsubscribe'])->toBe('<https://example.test/unsub?signature=x>');
});

it('builds a new-this-week block only from live listings published in the last days', function () {
    Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Fresh Cay'], 'published_at' => now()->subDays(3)]);
    Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Old Cay'], 'published_at' => now()->subDays(20)]);
    Island::factory()->create(['status' => 'draft', 'title' => ['en' => 'Draft Cay'], 'published_at' => now()->subDay()]);

    $block = app(SendNewsletter::class)->newListings(7);

    expect($block)->toContain('Fresh Cay')->toContain('/island/')->not->toContain('Old Cay')->not->toContain('Draft Cay');
    Island::query()->delete();
    expect(app(SendNewsletter::class)->newListings(7))->toBe('');
});

it('lets an admin send a test to themselves and then a real campaign from the admin, recorded in the history', function () {
    Mail::fake();
    $admin = staff('super_admin');
    NewsletterSubscriber::create(['email' => 'reader@example.test', 'confirmed_at' => now()]);
    Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Brand New Cay'], 'published_at' => now()]);

    $page = Livewire::actingAs($admin)->test(ListNewsletterCampaigns::class);
    $page->callAction('test', ['subject' => 'Hello', 'body' => 'Body text', 'include_new' => true]);
    Mail::assertQueued(NewsletterMessage::class, fn ($m) => $m->hasTo($admin->email) && str_starts_with($m->subjectLine, '[Test]') && str_contains($m->markdownBody, 'Brand New Cay'));
    expect(NewsletterCampaign::count())->toBe(0); // a test is not recorded

    Livewire::actingAs($admin)->test(ListNewsletterCampaigns::class)->callAction('send', ['subject' => 'Hello', 'body' => 'Body text', 'include_new' => false]);
    $campaign = NewsletterCampaign::firstOrFail();
    expect($campaign->recipients_count)->toBe(1)->and($campaign->body)->not->toContain('Brand New Cay');
    Mail::assertQueued(NewsletterMessage::class, fn ($m) => $m->hasTo('reader@example.test'));
    Livewire::actingAs($admin)->test(ListNewsletterCampaigns::class)->assertCanSeeTableRecords([$campaign]);
});

// ---------- audit export ----------

it('exports the last 90 days of the audit log as CSV', function () {
    $admin = staff('super_admin');
    $this->actingAs($admin);
    $island = Island::factory()->create(['status' => 'pending']);
    $island->update(['status' => 'live']); // logged by the activity log

    Livewire::actingAs($admin)->test(ListActivities::class)->callAction(TestAction::make('export'))->assertFileDownloaded('audit-'.now()->format('Ymd').'.csv');
});

// ---------- moderator ----------

it('gives moderators the review work and nothing else', function () {
    $mod = staff('moderator');
    $this->actingAs($mod);

    expect($mod->canAccessPanel(Filament\Facades\Filament::getPanel('admin')))->toBeTrue();
    foreach ([IslandResource::class, HostResource::class, ReviewResource::class] as $allowed) {
        expect($allowed::canViewAny())->toBeTrue($allowed);
    }
    foreach ([UserResource::class, ApiKeyResource::class, ActivityResource::class, NewsletterSubscriberResource::class, NewsletterCampaignResource::class, PageResource::class] as $denied) {
        expect($denied::canAccess())->toBeFalse($denied);
    }
    expect(ManageSite::canAccess())->toBeFalse();
    expect(Gate::forUser($mod)->allows('deleteAny', Island::class))->toBeFalse()->and(Gate::forUser($mod)->allows('create', Island::class))->toBeFalse();

    // ...while an admin keeps all of it.
    $this->actingAs(staff('admin'));
    expect(UserResource::canAccess())->toBeTrue()->and(ActivityResource::canAccess())->toBeTrue()->and(ManageSite::canAccess())->toBeTrue();
});

it('lets a moderator approve a listing, tells them when an edit needs a second look, and hides bulk import', function () {
    Notification::fake();
    $mod = staff('moderator');
    $island = Island::factory()->create(['status' => 'pending']);

    Livewire::actingAs($mod)->test(ListIslands::class)->assertOk()->callTableAction('approve', $island);
    expect($island->fresh()->status)->toBe('live');

    $live = Island::factory()->create(['status' => 'live', 'ownership_type' => 'freehold']);
    app(UpdateIslandDetails::class)($live, ['ownership_type' => 'other']);
    Notification::assertSentTo($mod, ListingSubmitted::class);

    $html = Livewire::actingAs($mod)->test(ListIslands::class)->html();
    expect($html)->not->toContain('Import / export');
    expect(Livewire::actingAs(staff('admin'))->test(ListIslands::class)->html())->toContain('Import / export');
});

// ---------- retention ----------

it('deletes old enquiries with their replies, unconfirmed signups and old failed jobs, and keeps the do-not-mail list', function () {
    $old = Enquiry::factory()->create(['created_at' => now()->subMonths(25)]);
    EnquiryReply::create(['enquiry_id' => $old->id, 'body' => 'Old reply']);
    $recent = Enquiry::factory()->create(['created_at' => now()->subMonths(3)]);

    NewsletterSubscriber::create(['email' => 'never@example.test', 'created_at' => now()->subDays(8)]);
    NewsletterSubscriber::create(['email' => 'fresh@example.test']);
    NewsletterSubscriber::create(['email' => 'keep@example.test', 'confirmed_at' => now()->subYear(), 'created_at' => now()->subYear()]);
    NewsletterSubscriber::create(['email' => 'unsub@example.test', 'confirmed_at' => now()->subYears(2), 'unsubscribed_at' => now()->subYears(2), 'created_at' => now()->subYears(2)]);

    foreach ([60, 2] as $days) {
        DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()->subDays($days)]);
    }

    $this->artisan('data:prune')->expectsOutputToContain('Deleted 1 old enquiries, 1 unconfirmed signups, 1 old failed jobs, 0 old shared shortlists.')->assertSuccessful();

    expect(Enquiry::find($old->id))->toBeNull()->and(Enquiry::find($recent->id))->not->toBeNull()->and(EnquiryReply::count())->toBe(0);
    expect(NewsletterSubscriber::pluck('email')->sort()->values()->all())->toBe(['fresh@example.test', 'keep@example.test', 'unsub@example.test']);
    expect(DB::table('failed_jobs')->count())->toBe(1);
    $this->get('/privacy')->assertSee('How long we keep it')->assertSee('24 months');
});

it('lets only a super admin give someone the moderator role from the user screen', function () {
    $target = User::factory()->create();
    $moderator = Role::findByName('moderator');

    Livewire::actingAs(staff('super_admin'))->test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['password' => 'a-long-test-password-1', 'roles' => [$moderator->id]])->call('save')->assertHasNoFormErrors();
    expect($target->fresh()->hasRole('moderator'))->toBeTrue();

    Livewire::actingAs(staff('admin'))->test(EditUser::class, ['record' => $target->getKey()])->assertFormFieldDisabled('roles');
});
