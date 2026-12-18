<?php

use App\Models\Island;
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
