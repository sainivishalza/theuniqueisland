<?php

use App\Models\Host;
use App\Models\Island;
use App\Models\IslandAvailability;
use App\Models\IslandCalendarFeed;
use App\Models\User;
use App\Support\CalendarImporter;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function otp(string $secret, int $windowsAhead = 0): string
{
    $g = app(Google2FA::class);

    return $g->oathTotp($secret, $g->getTimestamp() + $windowsAhead);
}

/** A user with two-factor already on. */
function userWithTwoFactor(): array
{
    $user = User::factory()->create(['password' => 'correct-horse-battery']);
    $secret = app(Google2FA::class)->generateSecretKey();
    $user->saveAppAuthenticationSecret($secret);
    $user->saveAppAuthenticationRecoveryCodes(['aaaaaa-bbbbbb', 'cccccc-dddddd']);

    return [$user, $secret];
}

// ---------- turning it on ----------

it('walks a user through setting up an authenticator app and shows recovery codes only once', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('security.show'))->assertOk()->assertSee('Set up two-factor sign-in');
    $this->actingAs($user)->post(route('security.start'))->assertRedirect(route('security.show'));

    $page = $this->actingAs($user)->get(route('security.show'))->assertSee('data:image/svg+xml;base64', false)->assertSee('Cannot scan?');
    $secret = session('two_factor.pending');
    expect($secret)->toHaveLength(32)->and($user->fresh()->getAppAuthenticationSecret())->toBeNull(); // not on until a code proves it works

    $this->actingAs($user)->post(route('security.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
    expect($user->fresh()->getAppAuthenticationSecret())->toBeNull();

    $this->actingAs($user)->post(route('security.confirm'), ['code' => otp($secret)])->assertRedirect(route('security.show'))->assertSessionHas('recovery_codes');
    expect($user->fresh()->getAppAuthenticationSecret())->toBe($secret)->and($user->fresh()->getAppAuthenticationRecoveryCodes())->toHaveCount(8);

    $first = $this->actingAs($user)->get(route('security.show'))->assertSee('It is')->assertSee('Recovery codes left: 8');
    $this->actingAs($user)->get(route('security.show'))->assertDontSee($user->fresh()->getAppAuthenticationRecoveryCodes()[0]); // not shown again
    $this->actingAs($user)->post(route('security.start'))->assertStatus(409);
    $this->get(route('security.show'))->assertOk(); // (same session as above: still signed in)
});

it('stores the secret encrypted and never exposes it', function () {
    [$user, $secret] = userWithTwoFactor();

    $raw = DB::table('users')->where('id', $user->id)->value('app_authentication_secret');
    expect($raw)->not->toContain($secret);
    expect(json_encode($user->fresh()->toArray()))->not->toContain($secret);
});

// ---------- signing in ----------

it('asks for a code after the password, and signs in only with a correct, unused code', function () {
    [$user, $secret] = userWithTwoFactor();

    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery'])->assertRedirect(route('two-factor'));
    $this->assertGuest();

    $this->post(route('two-factor.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
    $this->assertGuest();

    $code = otp($secret, 1);
    $this->post(route('two-factor.verify'), ['code' => $code])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);

    // The same code cannot be used again (replay).
    auth()->logout();
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery']);
    $this->post(route('two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('does not ask for a code from people who did not turn it on, and still rejects a wrong password', function () {
    $user = User::factory()->create(['password' => 'plain-password-12']);

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post('/login', ['email' => $user->email, 'password' => 'plain-password-12'])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

it('lets a recovery code in exactly once and refuses a stale or missing sign-in step', function () {
    [$user] = userWithTwoFactor();

    $this->get(route('two-factor'))->assertNotFound(); // no sign-in in progress
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery']);

    $this->post(route('two-factor.verify'), ['code' => 'AAAAAA-BBBBBB'])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->getAppAuthenticationRecoveryCodes())->toBe(['cccccc-dddddd']);

    auth()->logout();
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse-battery']);
    $this->post(route('two-factor.verify'), ['code' => 'aaaaaa-bbbbbb'])->assertSessionHasErrors('code'); // already used

    $this->travel(11)->minutes(); // the password step expires after ten minutes
    $this->get(route('two-factor'))->assertNotFound();
    $this->post(route('two-factor.verify'), ['code' => 'cccccc-dddddd'])->assertNotFound();
    $this->assertGuest();
});

it('turns it off only with the password and a code', function () {
    [$user, $secret] = userWithTwoFactor();

    $this->actingAs($user)->post(route('security.disable'), ['password' => 'nope', 'code' => otp($secret, 1)])->assertSessionHasErrors('password');
    $this->actingAs($user)->post(route('security.disable'), ['password' => 'correct-horse-battery', 'code' => '000000'])->assertSessionHasErrors('code');
    expect($user->fresh()->getAppAuthenticationSecret())->toBe($secret);

    $this->actingAs($user)->post(route('security.disable'), ['password' => 'correct-horse-battery', 'code' => otp($secret, 1)])->assertRedirect(route('security.show'));
    expect($user->fresh()->getAppAuthenticationSecret())->toBeNull()->and($user->fresh()->getAppAuthenticationRecoveryCodes())->toBeNull();
});

it('keeps the security page for signed-in people only', function () {
    $this->get(route('security.show'))->assertRedirect(route('login'));
    $this->post(route('security.start'))->assertRedirect(route('login'));
});

// ---------- calendar import ----------

it('refuses addresses that could reach the server itself or its network', function () {
    $importer = new CalendarImporter;

    foreach (['http://93.184.216.34/c.ics', 'ftp://93.184.216.34/c.ics', 'https://localhost/c.ics', 'https://127.0.0.1/c.ics', 'https://10.0.0.5/c.ics', 'https://192.168.1.1/c.ics', 'https://169.254.169.254/latest/meta-data', 'https://[::1]/c.ics',
        'https://user:pass@93.184.216.34/c.ics', 'https://93.184.216.34:8080/c.ics', 'not a url', '', 'https://'.str_repeat('a', 500).'.test/c.ics'] as $bad) {
        expect($importer->problem($bad))->not->toBeNull($bad);
    }

    expect($importer->problem('https://93.184.216.34/calendar/abc.ics'))->toBeNull();
});

it('reads booked dates from an iCal file: all-day, timed, wrapped lines, cancelled and past events', function () {
    $future = fn (int $days) => now()->addDays($days);
    $ics = implode("\r\n", [
        'BEGIN:VCALENDAR', 'VERSION:2.0',
        'BEGIN:VEVENT', 'DTSTART;VALUE=DATE:'.$future(10)->format('Ymd'), 'DTEND;VALUE=DATE:'.$future(13)->format('Ymd'), 'SUMMARY:Reserved', 'END:VEVENT',            // 3 nights: 10, 11, 12
        'BEGIN:VEVENT', 'DTSTART:'.$future(20)->format('Ymd').'T150000Z', 'DTEND:'.$future(22)->format('Ymd').'T110000Z', 'END:VEVENT',                                    // timed
        'BEGIN:VEVENT', 'DTSTART;VALUE=DATE:'.$future(30)->format('Ymd'), 'END:VEVENT',                                                                                     // no end: one day
        'BEGIN:VEVENT', 'DTSTART;VALUE=DATE:'.$future(40)->format('Ymd'), 'DTEND;VALUE=DATE:'.$future(42)->format('Ymd'), 'STATUS:CANCELLED', 'END:VEVENT',                 // cancelled
        'BEGIN:VEVENT', 'DTSTART;VALUE=DATE:'.now()->subDays(20)->format('Ymd'), 'DTEND;VALUE=DATE:'.now()->subDays(15)->format('Ymd'), 'END:VEVENT',                       // past
        'BEGIN:VEVENT', 'SUMMARY:Broken, no date', 'END:VEVENT',
        'BEGIN:VEVENT', 'DTSTART;VALUE=DATE:'.now()->addYears(5)->format('Ymd'), 'END:VEVENT',                                                                              // too far
        "BEGIN:VEVENT\r\nSUMMARY:Wrapped\r\n line\r\nDTSTART;VALUE=DATE:".$future(50)->format('Ymd')."\r\nDTEND;VALUE=DATE:".$future(51)->format('Ymd')."\r\nEND:VEVENT",
        'END:VCALENDAR',
    ]);

    expect((new CalendarImporter)->parse($ics))->toBe([
        [$future(10)->toDateString(), $future(12)->toDateString()],
        [$future(20)->toDateString(), $future(22)->toDateString()],
        [$future(30)->toDateString(), $future(30)->toDateString()],
        [$future(50)->toDateString(), $future(50)->toDateString()],
    ]);
});

function icsFor(int $from, int $to): string
{
    return "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nDTSTART;VALUE=DATE:".now()->addDays($from)->format('Ymd')."\r\nDTEND;VALUE=DATE:".now()->addDays($to)->format('Ymd')."\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
}

it('replaces imported dates on every sync, keeps them when the link fails, and never touches the hosts own blocks', function () {
    $island = Island::factory()->create(['status' => 'live']);
    $own = IslandAvailability::create(['island_id' => $island->id, 'date_from' => now()->addDays(100)->toDateString(), 'date_to' => now()->addDays(101)->toDateString(), 'status' => 'blocked']);
    $feed = IslandCalendarFeed::create(['island_id' => $island->id, 'url' => 'https://93.184.216.34/cal.ics']);
    $importer = new CalendarImporter;

    Http::fake(['93.184.216.34/*' => Http::response(icsFor(10, 12))]);
    expect($importer->sync($feed))->toBe(1)->and(IslandAvailability::where('feed_id', $feed->id)->count())->toBe(1)->and($feed->fresh()->last_synced_at)->not->toBeNull();

    Http::swap(new Factory);
    Http::fake(['93.184.216.34/*' => Http::response(icsFor(20, 22).str_replace("BEGIN:VCALENDAR\r\n", '', icsFor(30, 31)))]);
    $importer->sync($feed->fresh());
    expect(IslandAvailability::where('feed_id', $feed->id)->count())->toBe(2); // replaced, not added to

    Http::swap(new Factory);
    Http::fake(['93.184.216.34/*' => Http::response('server error', 500)]);
    expect($importer->sync($feed->fresh()))->toBe(0)->and(IslandAvailability::where('feed_id', $feed->id)->count())->toBe(2)->and($feed->fresh()->last_error)->toBe('The link did not return a calendar.');

    Http::swap(new Factory);
    Http::fake(['93.184.216.34/*' => Http::response('<html>not a calendar</html>')]);
    $importer->sync($feed->fresh());
    expect($feed->fresh()->last_error)->toBe('The link did not return a calendar.')->and(IslandAvailability::find($own->id))->not->toBeNull();

    Http::swap(new Factory);
    Http::fake(['93.184.216.34/*' => Http::response(str_repeat('x', CalendarImporter::MAX_BYTES + 1))]);
    $importer->sync($feed->fresh());
    expect($feed->fresh()->last_error)->toBe('The link did not return a calendar.');

    $private = IslandCalendarFeed::create(['island_id' => $island->id, 'url' => 'https://127.0.0.1/cal.ics']);
    Http::swap(new Factory);
    Http::fake();
    expect($importer->sync($private))->toBe(0)->and($private->fresh()->last_error)->toContain('public website');
    Http::assertNothingSent();
});

it('lets a host link, refresh and unlink a calendar for their own island only', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    Http::fake(['93.184.216.34/*' => Http::response(icsFor(10, 13))]);

    $this->actingAs($host->user)->post(route('host.feeds.store', $island), ['url' => 'https://127.0.0.1/x.ics'])->assertSessionHasErrors('url');
    $this->actingAs($host->user)->post(route('host.feeds.store', $island), ['url' => 'https://93.184.216.34/cal.ics'])->assertRedirect()->assertSessionHas('status', fn ($m) => str_contains($m, '1 booked period'));

    $feed = IslandCalendarFeed::firstOrFail();
    $this->actingAs($host->user)->get(route('host.availability', $island))->assertOk()->assertSee('Imported')->assertSee('93.184.216.34');
    $this->get(route('islands.calendar', $island->slug))->assertSee('SUMMARY:Unavailable'); // imported dates are unavailable to visitors too

    $stranger = Host::factory()->create(['status' => 'approved']);
    $stranger->user->assignRole('host');
    $this->actingAs($stranger->user)->post(route('host.feeds.sync', [$island, $feed]))->assertForbidden();
    $this->actingAs($stranger->user)->delete(route('host.feeds.destroy', [$island, $feed]))->assertForbidden();

    $this->actingAs($host->user)->post(route('host.feeds.sync', [$island, $feed]))->assertRedirect()->assertSessionHas('status', 'Calendar refreshed.');
    IslandCalendarFeed::create(['island_id' => $island->id, 'url' => 'https://93.184.216.34/b.ics']);
    IslandCalendarFeed::create(['island_id' => $island->id, 'url' => 'https://93.184.216.34/c.ics']);
    $this->actingAs($host->user)->post(route('host.feeds.store', $island), ['url' => 'https://93.184.216.34/d.ics'])->assertStatus(422);

    $this->actingAs($host->user)->delete(route('host.feeds.destroy', [$island, $feed]))->assertRedirect();
    expect(IslandAvailability::where('feed_id', $feed->id)->count())->toBe(0);
});

it('refreshes every linked calendar of live islands from the hourly command', function () {
    Http::fake(['93.184.216.34/*' => Http::response(icsFor(5, 7))]);
    $live = Island::factory()->create(['status' => 'live']);
    $draft = Island::factory()->create(['status' => 'draft']);
    IslandCalendarFeed::create(['island_id' => $live->id, 'url' => 'https://93.184.216.34/a.ics']);
    IslandCalendarFeed::create(['island_id' => $draft->id, 'url' => 'https://93.184.216.34/b.ics']);

    $this->artisan('calendar:sync')->expectsOutputToContain('Calendars checked: 1')->assertSuccessful();

    expect(IslandAvailability::where('island_id', $live->id)->count())->toBe(1)->and(IslandAvailability::where('island_id', $draft->id)->count())->toBe(0);
});
