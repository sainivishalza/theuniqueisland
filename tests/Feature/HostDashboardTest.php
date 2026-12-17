<?php

use App\Filament\Resources\Hosts\Pages\ListHosts;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\Review;
use App\Models\User;
use App\Notifications\HostApproved;
use App\Notifications\IslandStatusChanged;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function approvedHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

function admin(): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
}

// ---------- access control ----------

it('keeps guests, ordinary users and unapproved hosts out of the host area', function () {
    $this->get('/host')->assertRedirect('/login');

    $user = User::factory()->create();
    $this->actingAs($user)->get('/host')->assertRedirect(route('host.become'));

    $pending = Host::factory()->create(['status' => 'pending']);
    $this->actingAs($pending->user)->get('/host')->assertRedirect(route('host.become'));
});

it('forbids a host from touching another host\'s island on every route', function () {
    $owner = approvedHost();
    $island = Island::factory()->create(['host_id' => $owner->id]);
    $intruder = approvedHost()->user;
    $block = $island->availability()->create(['date_from' => now()->addDay(), 'date_to' => now()->addDays(2), 'status' => 'blocked']);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id]);

    $this->actingAs($intruder);
    $this->get(route('host.islands.wizard', [$island, 1]))->assertForbidden();
    $this->post(route('host.islands.wizard.save', [$island, 1]), [])->assertForbidden();
    $this->post(route('host.islands.submit', $island), [])->assertForbidden();
    $this->post(route('host.islands.status', $island), ['action' => 'pause'])->assertForbidden();
    $this->get(route('host.availability', $island))->assertForbidden();
    $this->post(route('host.availability.store', $island), [])->assertForbidden();
    $this->delete(route('host.availability.destroy', [$island, $block]))->assertForbidden();
    $this->patch(route('host.enquiries.update', $enquiry), ['status' => 'closed'])->assertForbidden();
    expect($enquiry->fresh()->status)->toBe('new');
});

it('requires login for every account route', function () {
    foreach (['/account', '/account/enquiries', '/account/profile', '/account/favourites', '/account/searches'] as $url) {
        $this->get($url)->assertRedirect('/login');
    }
});

// ---------- become a host ----------

it('takes a host application with a private ID document and blocks a second one', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('host.apply'), [
        'display_name' => 'Palawan Islands Co', 'bio' => str_repeat('We sell islands. ', 5),
        'id_document' => UploadedFile::fake()->create('licence.pdf', 200, 'application/pdf'),
    ])->assertRedirect(route('host.become'));

    $host = $user->fresh()->host;
    expect($host->status)->toBe('pending')->and($host->getFirstMedia('id_document')->disk)->toBe('local');

    $this->actingAs($user->fresh())->post(route('host.apply'), ['display_name' => 'x'])->assertStatus(409);
});

it('lets an admin approve a host, granting the role and emailing them', function () {
    Notification::fake();
    $host = Host::factory()->create(['status' => 'pending']);

    Livewire::actingAs(admin())->test(ListHosts::class)->callTableAction('approve', $host);

    expect($host->fresh()->status)->toBe('approved')->and($host->user->fresh()->hasRole('host'))->toBeTrue();
    Notification::assertSentTo($host->user, HostApproved::class);
    $this->actingAs($host->user->fresh())->get('/host')->assertOk();
});

// ---------- the wizard ----------

function fillWizard(TestCase $t, Island $island, int $photos = 5): void
{
    $t->post(route('host.islands.wizard.save', [$island, 1]), ['listing_type' => 'both', 'title' => 'Coral Key', 'country_code' => 'PH', 'region' => 'Palawan', 'lat' => 10.5, 'lng' => 119.2])->assertRedirect(route('host.islands.wizard', [$island, 2]));
    $t->post(route('host.islands.wizard.save', [$island, 2]), ['area_ha' => 12.5, 'island_type' => 'ocean', 'ownership_type' => 'torrens_title', 'amenities' => ['solar', 'dock']])->assertRedirect(route('host.islands.wizard', [$island, 3]));

    $files = collect(range(1, $photos))->map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 1200, 800))->all();
    $t->post(route('host.islands.wizard.save', [$island, 3]), ['photos' => $files, 'alt' => 'Beach view'])->assertRedirect(route('host.islands.wizard', [$island, 4]));

    $t->post(route('host.islands.wizard.save', [$island, 4]), ['sale_price' => 450000, 'sale_currency' => 'USD', 'rent_price_night' => 900, 'rent_currency' => 'USD', 'min_nights' => 3])->assertRedirect(route('host.islands.wizard', [$island, 5]));
    $t->post(route('host.islands.wizard.save', [$island, 5]), ['description' => str_repeat('A quiet coral island with white sand. ', 4)])->assertRedirect(route('host.islands.wizard', [$island, 6]));
}

it('walks a host through all six steps and submits for review', function () {
    $host = approvedHost();
    $this->actingAs($host->user);

    $this->post(route('host.islands.create'))->assertRedirect();
    $island = $host->islands()->first();
    expect($island->status)->toBe('draft');

    foreach (range(1, 6) as $step) {
        $this->get(route('host.islands.wizard', [$island, $step]))->assertOk();
    }

    fillWizard($this, $island);
    expect($island->fresh()->getMedia('photos'))->toHaveCount(5)->and($island->fresh()->getFirstMedia('photos')->getCustomProperty('alt'))->toBe('Beach view');

    $this->post(route('host.islands.submit', $island), [])->assertSessionHasErrors(['confirm_ownership', 'confirm_no_deposit']);
    $this->post(route('host.islands.submit', $island), ['confirm_ownership' => 1, 'confirm_no_deposit' => 1])->assertRedirect(route('host.dashboard'));

    $island = $island->fresh();
    expect($island->status)->toBe('pending')->and($island->slug)->toStartWith('coral-key-');
});

it('refuses to submit with too few photos and validates steps', function () {
    $host = approvedHost();
    $this->actingAs($host->user);
    $island = $host->islands()->create(['title' => ['en' => 'Untitled island'], 'status' => 'draft']);

    $this->post(route('host.islands.wizard.save', [$island, 1]), ['listing_type' => 'sale'])->assertSessionHasErrors(['title', 'country_code', 'lat', 'lng']);
    $this->post(route('host.islands.wizard.save', [$island, 3]), ['photos' => [UploadedFile::fake()->image('a.jpg')]])->assertSessionHasErrors('alt');
    $this->post(route('host.islands.wizard.save', [$island, 3]), ['documents' => [UploadedFile::fake()->create('x.exe', 10)]])->assertSessionHasErrors('documents.0');

    fillWizard($this, $island, photos: 2);
    $this->post(route('host.islands.submit', $island), ['confirm_ownership' => 1, 'confirm_no_deposit' => 1])->assertSessionHasErrors('submit');
    expect($island->fresh()->status)->toBe('draft');
});

it('pauses, resumes and marks a live island sold', function () {
    $host = approvedHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    $this->actingAs($host->user);

    $this->post(route('host.islands.status', $island), ['action' => 'pause']);
    expect($island->fresh()->status)->toBe('paused');
    $this->post(route('host.islands.status', $island), ['action' => 'resume']);
    expect($island->fresh()->status)->toBe('live');
    $this->post(route('host.islands.status', $island), ['action' => 'sold']);
    expect($island->fresh()->status)->toBe('sold');
});

it('manages availability dates that then hide the island from date searches', function () {
    $host = approvedHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'listing_type' => 'rent']);
    $this->actingAs($host->user);

    $from = now()->addDays(10)->toDateString();
    $to = now()->addDays(14)->toDateString();
    $this->post(route('host.availability.store', $island), ['date_from' => $from, 'date_to' => $to, 'status' => 'blocked'])->assertSessionHasNoErrors();
    $this->post(route('host.availability.store', $island), ['date_from' => $to, 'date_to' => $from, 'status' => 'blocked'])->assertSessionHasErrors('date_to');

    $this->get('/rent?check_in='.now()->addDays(11)->toDateString().'&check_out='.now()->addDays(12)->toDateString())->assertDontSee($island->slug);

    $this->delete(route('host.availability.destroy', [$island, $island->availability()->first()]));
    expect($island->availability()->count())->toBe(0);
});

// ---------- the whole journey ----------

it('goes from new user to host, approved listing, enquiry, lead, email and review', function () {
    Mail::fake();
    Notification::fake();

    // A new user applies and the admin approves.
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('host.apply'), [
        'display_name' => 'Coral Realty', 'bio' => str_repeat('Island specialists. ', 4), 'id_document' => UploadedFile::fake()->image('id.png'),
    ]);
    $host = $user->fresh()->host;
    Livewire::actingAs(admin())->test(ListHosts::class)->callTableAction('approve', $host);

    // The host lists an island with photos and submits it.
    $this->actingAs($user->fresh());
    $this->post(route('host.islands.create'));
    $island = $host->islands()->first();
    fillWizard($this, $island);
    $this->post(route('host.islands.submit', $island), ['confirm_ownership' => 1, 'confirm_no_deposit' => 1]);
    expect($island->fresh()->status)->toBe('pending');
    $this->get('/island/'.$island->fresh()->slug)->assertNotFound();

    // Admin approves; the host is notified and the island goes live.
    Livewire::actingAs(admin())->test(ListIslands::class)->callTableAction('approve', $island->fresh());
    expect($island->fresh()->status)->toBe('live');
    Notification::assertSentTo($user, IslandStatusChanged::class);

    // A visitor enquires; host and admin are emailed.
    auth()->logout();
    $visitor = User::factory()->create(['email' => 'buyer@example.test']);
    $this->actingAs($visitor)->get('/island/'.$island->fresh()->slug)->assertOk();
    $this->post(route('enquiries.store', $island->fresh()->slug), ['type' => 'buy', 'name' => 'Buyer', 'email' => 'buyer@example.test', 'message' => 'Is the title a Torrens title?'])->assertRedirect();
    Mail::assertQueued(EnquiryReceived::class, fn (EnquiryReceived $m) => $m->hasTo($user->email));

    // The host sees the lead and completes it.
    $enquiry = Enquiry::firstOrFail();
    $this->actingAs($user->fresh())->get('/host/enquiries')->assertOk()->assertSee('Is the title a Torrens title?');
    $this->get('/host')->assertOk()->assertSee('New enquiries');
    $this->patch(route('host.enquiries.update', $enquiry), ['status' => 'completed']);

    // Only now can the visitor review, once; admin moderation publishes it.
    $this->actingAs($visitor)->post(route('reviews.store', $island->fresh()->slug), ['rating' => 5, 'body' => 'Great host.'])->assertSessionHasNoErrors();
    $this->post(route('reviews.store', $island->fresh()->slug), ['rating' => 4])->assertStatus(409);
    $this->get('/island/'.$island->fresh()->slug)->assertDontSee('Great host.');

    Livewire::actingAs(admin())->test(ListReviews::class)->callTableAction('approve', Review::first());
    $this->actingAs($visitor)->get('/island/'.$island->fresh()->slug)->assertSee('Great host.');
});

it('only lets guests with a completed enquiry review', function () {
    $island = Island::factory()->create();
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->post(route('reviews.store', $island->slug), ['rating' => 5])->assertForbidden();

    Enquiry::factory()->create(['island_id' => $island->id, 'email' => $stranger->email, 'status' => 'contacted']);
    $this->actingAs($stranger)->post(route('reviews.store', $island->slug), ['rating' => 5])->assertForbidden();
});

// ---------- user dashboard ----------

it('updates the profile and applies the chosen currency', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('account.profile.update'), ['name' => 'New Name', 'currency' => 'GBP', 'locale' => 'en', 'country' => 'PH'])->assertSessionHasNoErrors();

    expect($user->fresh()->only('name', 'currency', 'country'))->toBe(['name' => 'New Name', 'currency' => 'GBP', 'country' => 'PH']);
    expect(session('currency'))->toBe('GBP');
    $this->put(route('account.profile.update'), ['name' => 'x', 'currency' => 'XXX', 'locale' => 'en'])->assertSessionHasErrors('currency');
});

it('shows the user their own enquiries only', function () {
    $user = User::factory()->create();
    Enquiry::factory()->create(['user_id' => $user->id, 'message' => 'My own question here']);
    Enquiry::factory()->create(['message' => 'Someone elses secret question']);

    $this->actingAs($user)->get('/account/enquiries')->assertOk()->assertSee('My own question here')->assertDontSee('Someone elses secret question');
});

it('deletes a user and their host data on request, keeping enquiries anonymised', function () {
    $host = approvedHost();
    $island = Island::factory()->create(['host_id' => $host->id]);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'user_id' => $host->user_id]);
    $other = Island::factory()->create();
    $kept = Enquiry::factory()->create(['island_id' => $other->id, 'user_id' => $host->user_id]);
    $user = $host->user;

    $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'wrong'])->assertSessionHasErrors('password');
    expect(User::find($user->id))->not->toBeNull();

    $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'password'])->assertRedirect(route('home'));

    expect(User::find($user->id))->toBeNull()->and(Host::find($host->id))->toBeNull()->and(Island::find($island->id))->toBeNull()
        ->and(Enquiry::find($kept->id)->user_id)->toBeNull();
    $this->assertGuest();
});
