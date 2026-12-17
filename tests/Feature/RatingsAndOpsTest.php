<?php

use App\Actions\Islands\DuplicateIsland;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Models\Island;
use App\Models\Review;
use App\Models\User;
use App\Notifications\FailedJobsDigest;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function review(Island $island, int $rating, string $status = 'approved'): Review
{
    return Review::create(['island_id' => $island->id, 'user_id' => User::factory()->create()->id, 'rating' => $rating, 'status' => $status]);
}

// ================= ratings =================

it('shows the average of approved reviews on cards and ignores pending and rejected ones', function () {
    $island = Island::factory()->create(['title' => ['en' => 'Rated Cay'], 'is_featured' => true]);
    review($island, 5);
    review($island, 4);
    review($island, 1, 'pending');
    review($island, 1, 'rejected');
    Island::factory()->create(['title' => ['en' => 'Unrated Cay'], 'is_featured' => true]);

    foreach (['/islands', '/'] as $url) {
        $this->get($url)->assertOk()->assertSee('★ 4.5 (2)', false)->assertSee('Rated 4.5 out of 5 from 2 reviews', false);
    }
    $html = $this->get('/islands')->getContent();
    expect(substr_count($html, '★ '))->toBe(1); // only the rated island shows stars
});

it('adds aggregateRating to the structured data only when there are approved reviews', function () {
    $rated = Island::factory()->create();
    $plain = Island::factory()->create();
    review($rated, 5);
    review($rated, 3);
    review($rated, 1, 'pending');

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/island/'.$rated->slug)->getContent(), $m);
    $ld = json_decode($m[1], true);
    expect($ld['aggregateRating'])->toMatchArray(['@type' => 'AggregateRating', 'ratingValue' => 4, 'reviewCount' => 2]);

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/island/'.$plain->slug)->getContent(), $m);
    expect(json_decode($m[1], true))->not->toHaveKey('aggregateRating');
});

// ================= failed jobs digest =================

it('emails admins a digest of failed jobs by type without exposing job data', function () {
    Notification::fake();
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('admin'));
    $this->artisan('queue:failed-digest')->expectsOutputToContain('No failed jobs')->assertSuccessful();
    Notification::assertNothingSent();

    $row = fn (string $class, $when) => ['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'exception' => 'boom',
        'payload' => json_encode(['displayName' => $class, 'data' => ['secret' => 'visitor@private.test']]), 'failed_at' => $when];
    DB::table('failed_jobs')->insert([$row('App\Mail\EnquiryReceived', now()->subHour()), $row('App\Mail\EnquiryReceived', now()->subHours(2)), $row('App\Notifications\HostApproved', now()->subHours(3)), $row('App\Mail\Old', now()->subDays(3))]);

    $this->artisan('queue:failed-digest')->assertSuccessful();

    Notification::assertSentTo($admin, FailedJobsDigest::class, function (FailedJobsDigest $n) {
        $mail = $n->toMail(new stdClass)->render();

        return $n->count === 3 && $n->summary === ['App\Mail\EnquiryReceived' => 2, 'App\Notifications\HostApproved' => 1]
            && ! str_contains($mail, 'visitor@private.test') && str_contains($mail, 'EnquiryReceived');
    });
});

// ================= duplicate island =================

it('duplicates an island as a clean draft without photos, reviews or flags', function () {
    $island = Island::factory()->create(['title' => ['en' => 'Original Key'], 'status' => 'live', 'is_featured' => true, 'is_verified' => true, 'is_demo' => true, 'views' => 99, 'sale_price' => 123000, 'source_url' => 'https://x.test/a', 'published_at' => now(), 'expires_at' => now()->addYear()]);
    $island->addMedia(UploadedFile::fake()->image('p.jpg'))->toMediaCollection('photos');
    review($island, 5);

    $copy = app(DuplicateIsland::class)($island);

    expect($copy->id)->not->toBe($island->id)->and($copy->status)->toBe('draft')->and($copy->getTranslation('title', 'en'))->toBe('Original Key (copy)')
        ->and($copy->slug)->not->toBe($island->slug)->and($copy->host_id)->toBe($island->host_id)->and((float) $copy->sale_price)->toBe(123000.0)
        ->and($copy->is_featured)->toBeFalse()->and($copy->is_verified)->toBeFalse()->and($copy->is_demo)->toBeFalse()->and($copy->views)->toBe(0)
        ->and($copy->published_at)->toBeNull()->and($copy->expires_at)->toBeNull()->and($copy->source_url)->toBeNull()
        ->and($copy->getMedia('photos'))->toHaveCount(0)->and($copy->reviews)->toHaveCount(0);
    expect($island->fresh()->status)->toBe('live')->and($island->getMedia('photos'))->toHaveCount(1);
});

it('offers duplicate in the admin table', function () {
    $island = Island::factory()->create(['title' => ['en' => 'Table Key']]);
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));

    Livewire::actingAs($admin)->test(ListIslands::class)->callTableAction('duplicate', $island)->assertNotified();

    expect(Island::where('status', 'draft')->count())->toBe(1);
});
