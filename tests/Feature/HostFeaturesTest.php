<?php

use App\Mail\EnquiryReplyMail;
use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Models\Host;
use App\Models\Island;
use App\Models\IslandAvailability;
use App\Notifications\ListingExpiring;
use App\Support\ListingQuality;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function featureHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

// ---------- replies ----------

it('lets a host reply from the dashboard: stored, emailed to the visitor, enquiry marked contacted', function () {
    Mail::fake();
    $host = featureHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'status' => 'new', 'email' => 'visitor@example.test', 'type' => 'buy']);

    $this->actingAs($host->user)->get(route('host.enquiries'))->assertOk()->assertSee('Send reply');
    $this->actingAs($host->user)->post(route('host.enquiries.reply', $enquiry), ['body' => 'Yes, the title is freehold. Happy to share the deed.', 'share_email' => '1'])->assertRedirect()->assertSessionHas('status');

    expect($enquiry->fresh()->status)->toBe('contacted')->and($enquiry->replies)->toHaveCount(1)->and($enquiry->replies->first()->shared_email)->toBeTrue();
    Mail::assertQueued(EnquiryReplyMail::class, fn ($m) => $m->hasTo('visitor@example.test') && $m->hasReplyTo($host->user->email));
    $this->actingAs($host->user)->get(route('host.enquiries'))->assertSee('Yes, the title is freehold');
});

it('keeps the host address private unless they choose to share it', function () {
    Mail::fake();
    $host = featureHost();
    $enquiry = Enquiry::factory()->create(['island_id' => Island::factory()->create(['host_id' => $host->id])->id, 'type' => 'general']);

    $this->actingAs($host->user)->post(route('host.enquiries.reply', $enquiry), ['body' => 'Thanks for asking.'])->assertRedirect();

    Mail::assertQueued(EnquiryReplyMail::class, fn ($m) => ! $m->hasReplyTo($host->user->email) && ! $m->hasReplyTo(''));
    expect($enquiry->replies->first()->shared_email)->toBeFalse();
});

it('does not let a host reply to someone elses enquiry, to a report, or to a message held by the scam screen', function () {
    Mail::fake();
    $host = featureHost();
    $other = featureHost();
    $mine = Island::factory()->create(['host_id' => $host->id]);
    $theirs = Enquiry::factory()->create(['island_id' => Island::factory()->create(['host_id' => $other->id])->id]);
    $report = Enquiry::factory()->create(['island_id' => $mine->id, 'type' => 'report', 'message' => 'The photos look copied']);
    $held = Enquiry::factory()->create(['island_id' => $mine->id, 'type' => 'buy', 'status' => 'flagged', 'message' => 'Western union please']);

    foreach ([$theirs, $report, $held] as $enquiry) {
        $this->actingAs($host->user)->post(route('host.enquiries.reply', $enquiry), ['body' => 'Hello there'])->assertForbidden();
    }
    Mail::assertNothingQueued();

    // And the inbox does not show reports or held messages to the host at all.
    $this->actingAs($host->user)->get(route('host.enquiries'))->assertDontSee('The photos look copied')->assertDontSee('Western union please');

    $this->actingAs($host->user)->post(route('host.enquiries.reply', Enquiry::factory()->create(['island_id' => $mine->id, 'type' => 'buy'])), ['body' => 'x'])->assertSessionHasErrors('body');
});

it('keeps reply templates per host, up to twenty, and only the owner can delete one', function () {
    $host = featureHost();
    $other = featureHost();

    $this->actingAs($host->user)->post(route('host.templates.store'), ['title' => 'Viewing', 'body' => 'You can visit any week.'])->assertRedirect();
    $template = $host->replyTemplates()->firstOrFail();
    Enquiry::factory()->create(['island_id' => Island::factory()->create(['host_id' => $host->id])->id, 'type' => 'buy']);
    $this->actingAs($host->user)->get(route('host.enquiries'))->assertSee('Viewing')->assertSee('You can visit any week.');
    $this->actingAs($other->user)->get(route('host.enquiries'))->assertDontSee('You can visit any week.');

    $this->actingAs($other->user)->delete(route('host.templates.destroy', $template))->assertNotFound();
    foreach (range(2, 20) as $i) {
        $host->replyTemplates()->create(['title' => "T{$i}", 'body' => 'text']);
    }
    $this->actingAs($host->user)->post(route('host.templates.store'), ['title' => 'One too many', 'body' => 'text'])->assertStatus(422);
    $this->actingAs($host->user)->delete(route('host.templates.destroy', $template))->assertRedirect();
    expect($host->replyTemplates()->count())->toBe(19);
});

// ---------- response time ----------

function repliedEnquiry(Host $host, int $minutesToReply): void
{
    $island = $host->islands()->first() ?? Island::factory()->create(['host_id' => $host->id]);
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'type' => 'buy', 'created_at' => now()->subDays(2)]);
    EnquiryReply::create(['enquiry_id' => $enquiry->id, 'user_id' => $host->user_id, 'body' => 'Reply', 'created_at' => now()->subDays(2)->addMinutes($minutesToReply)]);
}

it('claims a response time only with enough history, and only when it is reasonably quick', function () {
    $host = featureHost();
    expect($host->responseTimeLabel())->toBeNull();

    repliedEnquiry($host, 20);
    repliedEnquiry($host, 30);
    expect($host->fresh()->responseTimeLabel())->toBeNull(); // two is not enough to claim anything

    repliedEnquiry($host, 40);
    expect($host->fresh()->responseTimeLabel())->toBe('Usually replies within an hour');

    $slow = featureHost();
    foreach ([6000, 7000, 8000] as $m) {
        repliedEnquiry($slow, $m);
    }
    expect($slow->responseTimeLabel())->toBeNull(); // slower than three days: no badge

    $day = featureHost();
    foreach ([300, 600, 900] as $m) {
        repliedEnquiry($day, $m);
    }
    expect($day->responseTimeLabel())->toBe('Usually replies within a day');
    $this->get(route('hosts.show', $day))->assertSee('Usually replies within a day');
});

// ---------- listing quality ----------

it('scores a listing and says what to improve next', function () {
    $quality = new ListingQuality;
    $bare = Island::factory()->create(['description' => ['en' => 'Short.'], 'tagline' => null, 'amenities' => [], 'lat' => null, 'lng' => null, 'sale_price' => null, 'rent_price_night' => null, 'video_url' => null, 'ownership_type' => null, 'nearest_city' => null]);

    $poor = $quality->assess($bare->load('media'));
    expect($poor['score'])->toBeLessThan(20)->and($poor['tips'])->toContain('Upload ownership documents. Buyers and our reviewers look for them first.');

    $rich = Island::factory()->create(['description' => ['en' => str_repeat('A long and honest description. ', 20)], 'tagline' => ['en' => 'Quiet'], 'amenities' => ['solar', 'wifi', 'dock', 'well', 'boat'], 'lat' => 10, 'lng' => 120, 'sale_price' => 100000, 'video_url' => 'https://example.test/v', 'ownership_type' => 'freehold', 'nearest_city' => 'Coron']);
    $rich->addMedia(UploadedFile::fake()->create('deed.pdf', 10, 'application/pdf'))->toMediaCollection('documents', 'local');

    $good = $quality->assess($rich->fresh()->load('media'));
    expect($good['score'])->toBeGreaterThan($poor['score'] + 50)->and($good['tips'])->not->toContain('Upload ownership documents. Buyers and our reviewers look for them first.');
});

it('shows a getting-started checklist until everything is done, and quality on each island', function () {
    $host = featureHost();
    $this->actingAs($host->user)->get(route('host.dashboard'))->assertOk()->assertSee('Getting started')->assertSee('Add your first island');

    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'pending']);
    $this->actingAs($host->user)->get(route('host.dashboard'))->assertSee('Listing quality:');

    $host->update(['bio' => 'I have run island stays for ten years.']);
    foreach (range(1, 5) as $i) {
        $island->addMedia(UploadedFile::fake()->image("p{$i}.jpg", 40, 40))->toMediaCollection('photos');
    }
    $island->addMedia(UploadedFile::fake()->create('deed.pdf', 10, 'application/pdf'))->toMediaCollection('documents', 'local');
    $this->actingAs($host->user)->get(route('host.dashboard'))->assertDontSee('Getting started');
});

// ---------- calendar feed ----------

it('publishes the unavailable dates as an iCal feed, without names, only for live listings', function () {
    $island = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Cay, One; Two']]);
    IslandAvailability::create(['island_id' => $island->id, 'date_from' => '2027-03-10', 'date_to' => '2027-03-12', 'status' => 'booked']);

    $r = $this->get(route('islands.calendar', $island->slug))->assertOk();
    $body = $r->getContent();

    expect($r->headers->get('Content-Type'))->toContain('text/calendar')->and($r->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');
    expect($body)->toContain('BEGIN:VCALENDAR')->toContain('DTSTART;VALUE=DATE:20270310')->toContain('DTEND;VALUE=DATE:20270313')->toContain('SUMMARY:Unavailable')
        ->toContain('X-WR-CALNAME:Cay\, One\; Two')->not->toContain('booked');
    expect($body)->toContain("\r\n");

    $draft = Island::factory()->create(['status' => 'draft']);
    $this->get(route('islands.calendar', $draft->slug))->assertNotFound();
});

// ---------- one-click renew ----------

it('renews from the link in the reminder email without signing in, but only with a valid signature', function () {
    $island = Island::factory()->create(['status' => 'live', 'expires_at' => now()->addDays(5), 'expiry_warned_at' => now()]);
    $url = URL::temporarySignedRoute('host.renew-link', now()->addDay(), ['island' => $island->id]);

    $this->get(route('host.renew-link', $island))->assertForbidden();
    $this->get($url.'x')->assertForbidden();

    $this->get($url)->assertOk()->assertSee('Listing renewed');
    expect($island->fresh()->expires_at->isAfter(now()->addDays(300)))->toBeTrue()->and($island->fresh()->expiry_warned_at)->toBeNull();

    $far = Island::factory()->create(['status' => 'live', 'expires_at' => now()->addDays(300)]);
    $this->get(URL::temporarySignedRoute('host.renew-link', now()->addDay(), ['island' => $far->id]))->assertOk()->assertSee('Could not renew')->assertSee('not close enough');

    $mail = (string) (new ListingExpiring($island))->toMail($island->host->user)->render();
    expect($mail)->toContain('host/renew/'.$island->id)->toContain('signature=');
});

// ---------- photo order ----------

it('lets the owner reorder photos and choose the cover, and nobody else', function () {
    $host = featureHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'draft']);
    $ids = collect(range(1, 3))->map(fn ($i) => $island->addMedia(UploadedFile::fake()->image("p{$i}.jpg", 40, 40))->toMediaCollection('photos')->id);
    $order = fn () => $island->media()->where('collection_name', 'photos')->orderBy('order_column')->orderBy('id')->pluck('id')->all();

    expect($order())->toBe($ids->all());

    $this->actingAs($host->user)->post(route('host.islands.media.order', [$island, $ids[2], 'cover']))->assertRedirect();
    expect($order())->toBe([$ids[2], $ids[0], $ids[1]]);

    $this->actingAs($host->user)->post(route('host.islands.media.order', [$island, $ids[2], 'down']))->assertRedirect();
    expect($order())->toBe([$ids[0], $ids[2], $ids[1]]);

    $this->actingAs($host->user)->post(route('host.islands.media.order', [$island, $ids[0], 'up']))->assertRedirect(); // already first: no change
    expect($order())->toBe([$ids[0], $ids[2], $ids[1]]);

    $this->actingAs($host->user)->get(route('host.islands.wizard', [$island, 3]))->assertOk()->assertSee('Cover')->assertSee('Make cover');

    $stranger = featureHost();
    $this->actingAs($stranger->user)->post(route('host.islands.media.order', [$island, $ids[1], 'cover']))->assertForbidden();
    expect($order())->toBe([$ids[0], $ids[2], $ids[1]]);
    $this->actingAs($host->user)->post(route('host.islands.media.order', [$island, $ids[1], 'sideways']))->assertNotFound();
});
