<?php

use App\Actions\Outreach\DraftLeadInvitation;
use App\Models\Island;
use App\Models\OutreachLead;
use App\Models\User;
use App\Notifications\ListingSubmitted;
use App\Settings\OutreachSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array', 'agent.enabled' => true, 'agent.outreach_enabled' => true]);
    $this->lead = OutreachLead::create(['kind' => 'broker', 'name' => 'Blue Cay Islands', 'domain' => 'bluecay.example', 'website' => 'https://www.bluecay.example/',
        'email' => 'info@bluecay.example', 'listings' => ['Moon Island, Belize', 'Coral Cay Island'], 'score' => 2, 'status' => 'contacted', 'country_code' => 'BZ']);
    $this->url = URL::signedRoute('quick-listing', ['lead' => $this->lead->id]);
    $this->form = fn (array $over = []) => $over + [
        'island_name' => 'Moon Island', 'listing_type' => 'sale', 'country_code' => 'BZ', 'region' => 'Placencia', 'area_ha' => 4.5, 'price' => 2500000, 'currency' => 'USD',
        'description' => 'A quiet private island with a dock, a small house and white sand all around.', 'contact_name' => 'Ana Ruiz', 'contact_email' => 'ana@bluecay.example',
        'phone' => '+501 555 0100', 'rights' => '1', 'photos' => [UploadedFile::fake()->image('moon.jpg', 1600, 1000)],
    ];
});

it('lets an invited broker list an island in one form, waiting for review', function () {
    Notification::fake();
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->get($this->url)->assertOk()->assertSee('List your island')->assertSee('info@bluecay.example');
    $this->post($this->url, ($this->form)())->assertRedirect()->assertSessionHasNoErrors();

    $island = Island::sole();
    expect($island->status)->toBe('pending')->and($island->getTranslation('title', 'en'))->toBe('Moon Island')->and((float) $island->sale_price)->toBe(2500000.0)
        ->and($island->host->is_broker)->toBeTrue()->and($island->host->user->email)->toBe('info@bluecay.example')->and($island->getMedia('photos'))->toHaveCount(1)
        ->and($island->permission_date)->not->toBeNull()->and($this->lead->fresh()->status)->toBe('joined')->and($this->lead->fresh()->notes)->toContain('ana@bluecay.example');
    Notification::assertSentTo($admin, ListingSubmitted::class);
    $this->get(route('islands.show', $island->slug))->assertNotFound();

    $this->post($this->url, ($this->form)(['island_name' => 'Sun Island', 'listing_type' => 'rent', 'price' => 900]))->assertSessionHasNoErrors();
    expect(Island::count())->toBe(2)->and(Island::where('host_id', $island->host_id)->count())->toBe(2)->and((float) Island::latest('id')->first()->rent_price_night)->toBe(900.0);
});

it('needs the signed link, a photo and the rights box, and is not for law firms or staff accounts', function () {
    $this->post(route('quick-listing.store', ['lead' => $this->lead->id]), ($this->form)())->assertForbidden();
    $this->post($this->url, ($this->form)(['photos' => [], 'rights' => null]))->assertSessionHasErrors(['photos', 'rights']);

    $firm = OutreachLead::create(['kind' => 'lawyer', 'name' => 'Law', 'domain' => 'law.example', 'website' => 'https://law.example/', 'email' => 'info@law.example', 'status' => 'contacted']);
    $this->get(URL::signedRoute('quick-listing', ['lead' => $firm->id]))->assertNotFound();

    $staff = User::factory()->create(['email' => 'info@bluecay.example']);
    $staff->assignRole('admin');
    $this->post($this->url, ($this->form)())->assertSessionHasErrors('island_name');
    expect(Island::count())->toBe(0)->and($staff->fresh()->host)->toBeNull();
});

it('puts the listing link in the invitation to a broker', function () {
    $this->lead->update(['status' => 'found']);
    $draft = app(DraftLeadInvitation::class)($this->lead);

    expect($draft->body)->toContain('/list-your-island/'.$this->lead->id.'?signature=')->and($draft->body)->toContain('two minutes');
});

it('offers buyers whose search finds little a prefilled request that brokers can answer', function () {
    $this->get('/find-my-island?listing=rent&budget=900&min_area=2')->assertOk()->assertSee('Post what I am looking for')
        ->assertSee('listing_type=rent', false)->assertSee('budget=900', false);
    $this->get('/wanted?listing_type=rent&budget=900&min_area_ha=2')->assertOk()->assertSee('value="900"', false)->assertSee('value="2"', false);
});

it('opens the broker dashboard after the first island, and admin can switch both parts off', function () {
    Notification::fake();
    $this->post($this->url, ($this->form)())->assertSessionHas('dashboard', true);
    $broker = User::where('email', 'info@bluecay.example')->sole();
    expect($broker->hasRole('host'))->toBeTrue()->and($broker->email_verified_at)->not->toBeNull();
    Notification::assertSentTo($broker, ResetPassword::class);
    $this->actingAs($broker)->get('/host')->assertOk()->assertSee('Moon Island');
    auth()->logout();

    $s = app(OutreachSettings::class);
    $s->quick_listing_enabled = false;
    $s->save();
    $this->get($this->url)->assertNotFound();
    $this->lead->update(['status' => 'found', 'host_id' => null]);
    expect(app(DraftLeadInvitation::class)($this->lead)->body)->not->toContain('/list-your-island/');
});
