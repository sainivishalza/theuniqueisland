<?php

use App\Models\Faq;
use App\Models\Host;
use App\Models\Island;
use App\Notifications\DocumentsExpiring;
use App\Support\ListingRisk;
use App\Support\VideoEmbed;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

// ---------- video ----------

it('turns YouTube and Vimeo links into privacy-friendly embeds and refuses everything else', function () {
    expect(VideoEmbed::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(VideoEmbed::embedUrl('https://youtu.be/dQw4w9WgXcQ?si=x'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(VideoEmbed::embedUrl('https://www.youtube.com/shorts/dQw4w9WgXcQ'))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(VideoEmbed::embedUrl('https://vimeo.com/123456789'))->toBe('https://player.vimeo.com/video/123456789')
        ->and(VideoEmbed::embedUrl('https://player.vimeo.com/video/123456789'))->toBe('https://player.vimeo.com/video/123456789');

    foreach ([null, '', 'not a url', 'https://example.test/video.mp4', 'https://evil.test/watch?v=dQw4w9WgXcQ', 'javascript:alert(1)', 'https://www.youtube.com/watch?v="><script>', 'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', 'https://vimeo.com/channels/staff'] as $bad) {
        expect(VideoEmbed::embedUrl($bad))->toBeNull($bad ?? 'null');
    }
});

it('shows a click-to-play video, a plain link for other sites, and nothing without a video', function () {
    $yt = Island::factory()->create(['status' => 'live', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
    $other = Island::factory()->create(['status' => 'live', 'video_url' => 'https://example.test/tour']);
    $none = Island::factory()->create(['status' => 'live', 'video_url' => null]);

    $this->get('/island/'.$yt->slug)->assertSee('Play the video')->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)->assertSee('only when you press play');
    $this->get('/island/'.$other->slug)->assertSee('Watch the video (opens another site)')->assertDontSee('<iframe', false);
    $this->get('/island/'.$none->slug)->assertDontSee('Play the video')->assertDontSee('Watch the video');
});

// ---------- access facts ----------

it('shows how to get there and the climate, and lets the host fill them in', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'draft']);

    $this->actingAs($host->user)->post(route('host.islands.wizard.save', [$island, 2]), [
        'area_ha' => 12, 'island_type' => 'ocean', 'ownership_type' => 'freehold',
        'nearest_airport' => 'Busuanga (USU)', 'airport_distance_km' => 38.5, 'boat_access' => '40 minutes by boat from the pier', 'climate' => 'Tropical, dry season November to April',
    ])->assertSessionHasNoErrors();

    $island->refresh()->update(['status' => 'live', 'nearest_city' => 'Coron']);
    $this->get('/island/'.$island->slug)->assertSee('Getting there and climate')->assertSee('Busuanga (USU), 38.5 km away')->assertSee('40 minutes by boat')->assertSee('dry season November to April');

    $bare = Island::factory()->create(['status' => 'live', 'nearest_city' => null, 'nearest_airport' => null, 'boat_access' => null, 'climate' => null]);
    $this->get('/island/'.$bare->slug)->assertDontSee('Getting there and climate');

    $this->getJson('/api/v1/islands/'.$island->slug)->assertOk()->assertJsonPath('data.access.nearest_airport', 'Busuanga (USU)')->assertJsonPath('data.access.airport_distance_km', 38.5);
});

// ---------- document expiry ----------

it('reminds a host once when the lease or permit ends within a month, again later, never for drafts', function () {
    Notification::fake();
    $soon = Island::factory()->create(['status' => 'live', 'documents_expire_on' => now()->addDays(20)]);
    $far = Island::factory()->create(['status' => 'live', 'documents_expire_on' => now()->addDays(90)]);
    $draft = Island::factory()->create(['status' => 'draft', 'documents_expire_on' => now()->addDays(5)]);
    $none = Island::factory()->create(['status' => 'live', 'documents_expire_on' => null]);

    $this->artisan('documents:remind')->expectsOutputToContain('Reminders sent: 1')->assertSuccessful();
    Notification::assertSentTo($soon->host->user, DocumentsExpiring::class);
    Notification::assertNotSentTo($far->host->user, DocumentsExpiring::class);
    Notification::assertNotSentTo($draft->host->user, DocumentsExpiring::class);
    Notification::assertNotSentTo($none->host->user, DocumentsExpiring::class);

    $this->artisan('documents:remind')->expectsOutputToContain('Reminders sent: 0'); // not twice in a row
    $this->travel(32)->days();
    $this->artisan('documents:remind')->expectsOutputToContain('Reminders sent: 1'); // a month later, still unresolved

    $mail = (string) (new DocumentsExpiring($soon->fresh()))->toMail($soon->host->user)->render();
    expect($mail)->toContain('valid until')->toContain('/wizard/3');
});

it('lets a host save the lease date, rejects a past one, and flags an expired date to reviewers', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'draft']);
    $date = now()->addMonths(8)->toDateString();

    $this->actingAs($host->user)->post(route('host.islands.wizard.save', [$island, 3]), ['documents_expire_on' => $date])->assertSessionHasNoErrors();
    expect($island->fresh()->documents_expire_on->toDateString())->toBe($date);

    $this->actingAs($host->user)->post(route('host.islands.wizard.save', [$island, 3]), ['documents_expire_on' => now()->subDay()->toDateString()])->assertSessionHasErrors('documents_expire_on');

    $island->update(['documents_expire_on' => now()->subDays(3)]);
    expect(implode(' | ', (new ListingRisk)->flags($island->fresh())))->toContain('The lease or permit date has passed');
});

// ---------- structured data ----------

it('publishes FAQ and breadcrumb data for search engines', function () {
    Faq::create(['question' => ['en' => 'Can I pay a deposit here?'], 'answer' => ['en' => 'No, we never take payments.'], 'sort' => 1]);

    $faq = $this->get('/faq')->assertOk()->getContent();
    expect($faq)->toContain('"@type":"FAQPage"')->toContain('Can I pay a deposit here?')->toContain('No, we never take payments.');

    $list = $this->get('/islands')->getContent();
    expect($list)->toContain('"@type":"BreadcrumbList"')->toContain('"name":"All private islands"');
});
