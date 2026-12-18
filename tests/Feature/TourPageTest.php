<?php

use App\Models\Island;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function liveIslandWithPanoramas(int $count = 2): Island
{
    $island = Island::factory()->create(['status' => 'live', 'video_url' => null]);

    foreach (range(1, $count) as $i) {
        $island->panoramas()->create(['label' => "Scene {$i}", 'sort' => $i])->addMedia(UploadedFile::fake()->image("p{$i}.jpg", 4000, 2000))->toMediaCollection('panorama');
    }

    return $island;
}

it('shows the 360 button, the honest label and the scene data only when 360 photos exist', function () {
    $island = liveIslandWithPanoramas();

    $this->get(route('islands.show', $island->slug))->assertOk()
        ->assertSee('data-tour-open', false)->assertSee('id="tour-data"', false)->assertSee('id="tour-overlay"', false)
        ->assertSee('360 photo tour')->assertSee('Real 360 degree photos taken on the island')->assertSee('Scene 1');

    $plain = Island::factory()->create(['status' => 'live', 'video_url' => null]);
    $this->get(route('islands.show', $plain->slug))->assertOk()->assertDontSee('data-tour-open', false)->assertDontSee('tour-overlay', false);
});

it('labels artwork as Illustrated 3D and never as a photo', function () {
    $island = Island::factory()->create(['status' => 'live', 'video_url' => null, 'tour_mode' => 'illustrated']);

    $this->get(route('islands.show', $island->slug))->assertOk()
        ->assertSee('Illustrated 3D')->assertSee('It is not a photograph')->assertDontSee('360 photo tour');
});

it('does not add queries per panorama to the island page', function () {
    $few = liveIslandWithPanoramas(1);
    $many = liveIslandWithPanoramas(6);

    DB::enableQueryLog();
    $this->get(route('islands.show', $few->slug))->assertOk();
    $fewQueries = count(DB::getQueryLog());
    DB::flushQueryLog();
    $this->get(route('islands.show', $many->slug))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($fewQueries + 1);
});

it('loads the 360 viewer as a separate file, not inside the main script', function () {
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);

    expect($manifest)->toHaveKey('resources/js/tour.js')
        ->and($manifest['resources/js/app.js']['dynamicImports'] ?? [])->toContain('resources/js/tour.js');
});

it('shows a quiet lazy video for an .mp4 link, a click-to-play embed for YouTube and a plain link for anything else', function () {
    $mp4 = Island::factory()->create(['status' => 'live', 'video_url' => 'https://example.com/drone.mp4']);
    $this->get(route('islands.show', $mp4->slug))->assertOk()->assertSee('<video', false)->assertSee('preload="none"', false)->assertSee('muted', false)->assertSee('playsinline', false)->assertSee('Drone video');

    $youtube = Island::factory()->create(['status' => 'live', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
    $this->get(route('islands.show', $youtube->slug))->assertOk()->assertDontSee('<video', false)->assertSee('Play the video');

    $other = Island::factory()->create(['status' => 'live', 'video_url' => 'https://example.com/page']);
    $this->get(route('islands.show', $other->slug))->assertOk()->assertDontSee('<video', false)->assertSee('Watch the video (opens another site)');
});

it('offers the satellite view, the fly-to button and the distances next to the map', function () {
    $island = Island::factory()->create(['status' => 'live', 'lat' => 10.5, 'lng' => 119.5, 'nearest_city' => 'Coron', 'distance_to_city_km' => 12.5, 'nearest_airport' => 'Busuanga', 'airport_distance_km' => 30]);

    $this->get(route('islands.show', $island->slug))->assertOk()
        ->assertSee('Fly to the island (satellite)')->assertSee('Satellite')->assertSee('Nearest town: Coron, 12.5 km')->assertSee('Nearest airport: Busuanga, 30 km');
});

it('allows the satellite tiles in the content security policy', function () {
    $island = Island::factory()->create(['status' => 'live']);

    expect($this->get(route('islands.show', $island->slug))->headers->get('Content-Security-Policy-Report-Only') ?? $this->get('/')->headers->get('Content-Security-Policy'))->toContain('server.arcgisonline.com');
});

it('labels an uploaded 3D model Real 3D scan only when the owner says it is one', function () {
    $island = Island::factory()->create(['status' => 'live', 'video_url' => null, 'tour_mode' => 'none']);
    $island->addMedia(UploadedFile::fake()->createWithContent('m.glb', 'glTF'.str_repeat('0', 100)))->toMediaCollection('model');

    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('View the 3D scan')->assertSee('id="model-stage"', false)->assertSee('Illustrated 3D')->assertDontSee('Real 3D scan');

    $island->update(['tour_mode' => 'scan']);
    app(PageCache::class)::flush();
    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('Real 3D scan')->assertSee('A 3D model made from real photographs');
});

it('filters islands that have a virtual tour on the website and in the API', function () {
    $withVideo = Island::factory()->create(['status' => 'live', 'video_url' => 'https://example.com/a.mp4']);
    $withPano = liveIslandWithPanoramas(1);
    $withModel = Island::factory()->create(['status' => 'live', 'video_url' => null]);
    $withModel->addMedia(UploadedFile::fake()->createWithContent('m.glb', 'glTF'.str_repeat('0', 100)))->toMediaCollection('model');
    $plain = Island::factory()->create(['status' => 'live', 'video_url' => null]);

    $slugs = collect($this->getJson('/api/v1/islands?tour=1&per_page=50')->assertOk()->json('data'))->pluck('slug');
    expect($slugs)->toContain($withVideo->slug, $withPano->slug, $withModel->slug)->not->toContain($plain->slug);

    $this->get(route('islands.index', ['tour' => 1]))->assertOk()->assertSee($withPano->getTranslation('title', 'en'))->assertDontSee($plain->getTranslation('title', 'en'));
    $this->get(route('islands.index'))->assertOk()->assertSee('Virtual tour available');
});

it('shows tour badges on cards without extra queries per island', function () {
    liveIslandWithPanoramas(1);
    $this->get(route('islands.index'))->assertOk()->assertSee('360° tour');

    Island::factory()->count(6)->create(['status' => 'live'])->each(fn ($i) => $i->panoramas()->create(['label' => 'x']));
    DB::enableQueryLog();
    $this->get(route('islands.index', ['q' => 'zzz-no-such']))->assertOk();
    $few = count(DB::getQueryLog());
    DB::flushQueryLog();
    $this->get(route('islands.index'))->assertOk();

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($few + 6);
});

it('never says a demo island\'s 360 photos were taken there', function () {
    $island = liveIslandWithPanoramas(1);
    $island->forceFill(['is_demo' => true])->save();

    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('They were not taken on this island.')->assertDontSee('photos taken on the island');
});
