<?php

use App\Actions\Enquiries\SubmitEnquiry;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Settings\VerificationSettings;
use App\Support\EnquiryScreening;
use App\Support\ListingRisk;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

// ---------- verified badge ----------

it('awards the Verified badge only when documents were seen AND the host was spoken to, and takes it back when that changes', function () {
    // These checks are about our team's own two checks; the lawyer's confirmation is covered in OwnershipVerificationTest.
    app(VerificationSettings::class)->fill(['needs_lawyer' => false])->save();
    $island = Island::factory()->create(['verification' => null]);
    expect($island->is_verified)->toBeFalse();

    $island->update(['verification' => ['documents_seen']]);
    expect($island->fresh()->is_verified)->toBeFalse()->and($island->fresh()->verified_at)->toBeNull();

    $island->update(['verification' => ['documents_seen', 'host_called']]);
    $first = $island->fresh();
    expect($first->is_verified)->toBeTrue()->and($first->verified_at)->not->toBeNull();

    $island->update(['verification' => ['documents_seen', 'host_called', 'site_visit']]);
    expect($island->fresh()->verified_at->equalTo($first->verified_at))->toBeTrue(); // the date of first verification is kept

    $island->update(['is_verified' => true, 'verification' => ['host_called']]); // setting the flag by hand does nothing
    expect($island->fresh()->is_verified)->toBeFalse()->and($island->fresh()->verified_at)->toBeNull();
});

it('explains the badge on a public page and links to it from a verified listing', function () {
    // These checks are about our team's own two checks; the lawyer's confirmation is covered in OwnershipVerificationTest.
    app(VerificationSettings::class)->fill(['needs_lawyer' => false])->save();
    $island = Island::factory()->create(['status' => 'live', 'verification' => ['documents_seen', 'host_called']]);

    $this->get('/how-we-verify')->assertOk()->assertSee('not a legal opinion', false)->assertSee('independent local lawyer', false);
    $this->get('/island/'.$island->slug)->assertSee(route('how-we-verify'), false)->assertSee('Verified listing');
});

// ---------- scam screening ----------

it('scores payment-scam wording and links, and leaves ordinary messages alone', function () {
    $screen = new EnquiryScreening;

    expect($screen->flagged('Hello, is the title freehold and can I visit in March with my family?'))->toBeFalse();
    expect($screen->flagged('Please send a Western Union deposit today'))->toBeTrue();
    expect($screen->flagged('I can pay in bitcoin'))->toBeTrue();
    expect($screen->flagged('Interested, see https://example.test/a'))->toBeFalse(); // one link alone is fine
    expect($screen->flagged('Act now, urgent: https://a.test http://b.test www.c.test'))->toBeTrue();
    expect($screen->score('gift card and usdt')['reasons'])->toContain('mentions "gift card"', 'mentions "usdt"');
});

it('holds a suspicious enquiry for the admin, emails only the admin, and shows the visitor the same confirmation', function () {
    Mail::fake();
    $island = Island::factory()->create(['status' => 'live']);
    $admin = app(SiteSettings::class)->contact_email;

    $this->post(route('enquiries.store', $island->slug), ['type' => 'buy', 'name' => 'Sam', 'email' => 'sam@example.test', 'message' => 'I will pay by Western Union and bitcoin, reply fast'])
        ->assertRedirect()->assertSessionHas('status');

    $enquiry = Enquiry::firstOrFail();
    expect($enquiry->status)->toBe('flagged');
    Mail::assertQueued(EnquiryReceived::class, fn ($m) => $m->hasTo($admin) && ! $m->hasTo($island->host->user->email));
    Mail::assertQueued(EnquiryReceived::class, 1);
});

it('lets an admin release a held enquiry to the host exactly once', function () {
    Mail::fake();
    $island = Island::factory()->create(['status' => 'live']);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'status' => 'flagged', 'message' => 'Western union is fine for me?']);
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));

    Livewire::actingAs($admin)->test(ListEnquiries::class)->assertTableActionVisible('release', $enquiry)->callTableAction('release', $enquiry);
    expect($enquiry->fresh()->status)->toBe('new');
    Mail::assertQueued(EnquiryReceived::class, fn ($m) => $m->hasTo($island->host->user->email));

    Mail::fake();
    app(SubmitEnquiry::class)->release($enquiry->fresh()); // already released: nothing more is sent
    Mail::assertNothingQueued();
    Livewire::actingAs($admin)->test(ListEnquiries::class)->assertTableActionHidden('release', $enquiry->fresh());
});

// ---------- reports ----------

it('sends a report about a listing to the admin only, never to the host, and filters it in the admin', function () {
    Mail::fake();
    $island = Island::factory()->create(['status' => 'live']);

    $this->post(route('enquiries.store', $island->slug), ['type' => 'report', 'name' => 'Rae', 'email' => 'rae@example.test', 'message' => 'The photos look copied from another site'])->assertRedirect();

    expect(Enquiry::where('type', 'report')->count())->toBe(1)->and(Enquiry::first()->status)->toBe('new');
    Mail::assertQueued(EnquiryReceived::class, 1);
    Mail::assertNotQueued(EnquiryReceived::class, fn ($m) => $m->hasTo($island->host->user->email));

    $other = Enquiry::factory()->create(['type' => 'buy']);
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
    Livewire::actingAs($admin)->test(ListEnquiries::class)->filterTable('type', 'report')->assertCanSeeTableRecords(Enquiry::where('type', 'report')->get())->assertCanNotSeeTableRecords([$other]);
});

// ---------- listing risk ----------

it('flags a listing with no documents, scam wording, or a price far below similar islands', function () {
    $island = Island::factory()->create(['status' => 'pending', 'country_code' => 'PH', 'sale_price' => 1000, 'area_ha' => 10, 'sale_currency' => 'USD', 'description' => ['en' => 'Pay the deposit to secure it by Western Union'], 'rules' => null]);
    Island::factory()->count(6)->create(['status' => 'live', 'country_code' => 'PH', 'sale_currency' => 'USD', 'sale_price' => 1_000_000, 'area_ha' => 10]);

    $flags = implode(' | ', (new ListingRisk)->flags($island));

    expect($flags)->toContain('No ownership documents uploaded')->toContain('under a quarter of the median')->toContain('western union');
});

it('does not guess a price flag without enough comparable listings, and flags nothing on a clean one', function () {
    $island = Island::factory()->create(['status' => 'pending', 'country_code' => 'FJ', 'sale_price' => 10, 'area_ha' => 10, 'sale_currency' => 'USD', 'description' => ['en' => 'A lovely quiet island']]);
    Island::factory()->count(2)->create(['status' => 'live', 'country_code' => 'FJ', 'sale_currency' => 'USD', 'sale_price' => 1_000_000, 'area_ha' => 10]);
    $island->addMedia(UploadedFile::fake()->create('deed.pdf', 20, 'application/pdf'))->toMediaCollection('documents', 'local');

    expect((new ListingRisk)->flags($island->fresh()))->toBe([]);
});
