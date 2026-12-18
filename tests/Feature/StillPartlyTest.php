<?php

use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Island;
use App\Notifications\EnquiryFollowUp;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('sends one follow-up, a week later, only to people who asked', function () {
    Notification::fake();
    $island = Island::factory()->create(['status' => 'live']);
    $asked = Enquiry::factory()->create(['island_id' => $island->id, 'status' => 'new', 'follow_up_consent' => true]);
    Enquiry::factory()->create(['island_id' => $island->id, 'status' => 'new', 'follow_up_consent' => false]);

    $this->artisan('enquiries:follow-up')->assertSuccessful();
    Notification::assertNothingSent(); // too soon

    $this->travel(8)->days();
    $this->artisan('enquiries:follow-up');
    $this->artisan('enquiries:follow-up');

    Notification::assertSentTimes(EnquiryFollowUp::class, 1);
    expect($asked->fresh()->follow_up_sent_at)->not->toBeNull();
});

it('names an expert only when one is recorded', function () {
    Faq::create(['question' => ['en' => 'Who checks titles?'], 'answer' => ['en' => 'A lawyer.'], 'sort' => 1, 'answered_by' => 'A. Reyes', 'answered_by_role' => 'Property lawyer']);

    $this->get(route('faq'))->assertSee('Answered by A. Reyes, Property lawyer');
});

it('adds captions to an mp4 video when the file is uploaded', function () {
    $island = Island::factory()->create(['status' => 'live', 'video_url' => 'https://example.com/a.mp4']);
    $this->get(route('islands.show', $island->slug))->assertDontSee('<track', false);

    $island->addMedia(UploadedFile::fake()->createWithContent('c.vtt', "WEBVTT\n\n00:00.000 --> 00:02.000\nHello\n"))->toMediaCollection('captions');
    app(PageCache::class)::flush();
    $this->get(route('islands.show', $island->slug))->assertSee('<track kind="captions"', false);
});

it('offers open map places and lets the policy reach that service', function () {
    $island = Island::factory()->create(['status' => 'live', 'lat' => 10, 'lng' => 120]);
    $response = $this->get(route('islands.show', $island->slug))->assertSee('Show hospitals, airfields and ferries');

    expect($response->headers->get('Content-Security-Policy'))->toContain('https://overpass-api.de');
});
