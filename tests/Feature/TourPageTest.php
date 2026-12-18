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
