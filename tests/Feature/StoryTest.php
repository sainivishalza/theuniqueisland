<?php

use App\Models\Host;
use App\Models\Island;
use App\Support\StoryScenes;
use App\Support\Tour;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function storyIsland(array $attributes = []): Island
{
    return Island::factory()->create(['status' => 'live', 'story_enabled' => true, 'video_url' => null, ...$attributes]);
}

function addPhotos(Island $island, int $count): void
{
    foreach (range(1, $count) as $i) {
        $island->addMedia(UploadedFile::fake()->image("p{$i}.jpg", 1600, 900))->toMediaCollection('photos');
    }
}

it('shows the story only for a live island whose owner switched it on', function () {
    $off = Island::factory()->create(['status' => 'live', 'story_enabled' => false]);
    $draft = Island::factory()->create(['status' => 'draft', 'story_enabled' => true]);

    $this->get(route('islands.story', $off->slug))->assertNotFound();
    $this->get(route('islands.story', $draft->slug))->assertNotFound();
    $this->get(route('islands.story', storyIsland()->slug))->assertOk()->assertSee('data-story', false)->assertSee('story-loader', false);
});

it('builds scenes only from material the island really has', function () {
    $bare = storyIsland(['area_ha' => null, 'sale_price' => null, 'rent_price_night' => null, 'bedrooms' => null, 'max_guests' => null, 'description' => ['en' => ''], 'climate' => null, 'nearest_airport' => null, 'boat_access' => null, 'nearest_city' => null]);
    $keys = fn (Island $i) => collect(app(StoryScenes::class)->for($i, app(Tour::class)->for($i), $i->getMedia('photos')))->pluck('key')->all();

    expect($keys($bare))->toBe(['hero', 'legal', 'cta']);

    $rich = storyIsland(['area_ha' => 12]);
    $rich->panoramas()->create(['label' => 'Dock'])->addMedia(UploadedFile::fake()->image('d.jpg', 4000, 2000))->toMediaCollection('panorama');
    addPhotos($rich, 2);
    expect($keys($rich->fresh()))->toBe(['hero', 'approach', 'tour', 'analysis', 'legal', 'editorial', 'cta']);

    $video = storyIsland(['video_url' => 'https://example.com/drone.mp4']);
    expect($keys($video))->toContain('approach');
    $youtube = storyIsland(['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
    expect($keys($youtube))->not->toContain('approach'); // an embed cannot play quietly in the background
});

it('repairs saved scene data: unknown and repeated keys dropped, missing ones added, captions cleaned', function () {
    $fixed = StoryScenes::normalize([
        ['key' => 'cta', 'enabled' => true, 'caption' => '<b>Visit</b> us'],
        ['key' => 'hologram', 'enabled' => true],
        ['key' => 'cta', 'enabled' => false],
        ['key' => 'hero', 'enabled' => false, 'caption' => str_repeat('x', 200)],
    ]);

    expect(array_column($fixed, 'key'))->toBe(['cta', 'hero', 'approach', 'tour', 'analysis', 'legal', 'editorial'])
        ->and($fixed[0]['caption'])->toBe('Visit us')->and($fixed[1]['enabled'])->toBeFalse()->and(mb_strlen($fixed[1]['caption']))->toBe(60);
    expect(StoryScenes::normalize(null))->toBe(StoryScenes::defaults());
});

it('follows the owner order, switches and captions', function () {
    $island = storyIsland(['area_ha' => 5, 'story_scenes' => [
        ['key' => 'cta', 'enabled' => true, 'caption' => 'Come and see it'], ['key' => 'legal', 'enabled' => false, 'caption' => ''], ['key' => 'hero', 'enabled' => true, 'caption' => ''],
    ]]);

    $html = $this->get(route('islands.story', $island->slug))->assertOk()->assertSee('Come and see it')->assertDontSee('Documents we check')->getContent();

    expect(strpos($html, 'data-scene="cta"'))->toBeLessThan(strpos($html, 'data-scene="hero"'));
});

it('keeps the honest labels, the ownership note and the scam warning on the story', function () {
    $island = storyIsland(['tour_mode' => 'illustrated', 'ownership_type' => 'tax_declaration', 'sale_price' => 450000, 'sale_currency' => 'USD', 'area_ha' => 10]);
    $island->panoramas()->create(['label' => 'The dock'])->addMedia(UploadedFile::fake()->image('d.jpg', 4000, 2000))->toMediaCollection('panorama');

    $this->get(route('islands.story', $island->slug))->assertOk()
        ->assertSee('360 photo tour')->assertSee('Illustrated 3D')->assertSee('Tax declaration only')->assertSee('Never pay a deposit before verifying title')
        ->assertSee('USD 450,000')->assertSee('data-tour-open', false)->assertSee('id="tour-overlay"', false)->assertSee('not yet done');
});

it('lets the owner save story scenes and keeps other hosts out', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = Island::factory()->create(['host_id' => $host->id]);

    $this->actingAs($host->user)->post(route('host.tour.scenes', $island), ['scenes' => [
        'hero' => ['order' => 2, 'caption' => 'Welcome', 'enabled' => '1'], 'cta' => ['order' => 1, 'caption' => ''], 'legal' => ['order' => 3, 'enabled' => '1'],
    ]])->assertSessionHasNoErrors();

    $saved = $island->fresh()->story_scenes;
    expect(array_slice(array_column($saved, 'key'), 0, 3))->toBe(['cta', 'hero', 'legal'])
        ->and(collect($saved)->firstWhere('key', 'cta')['enabled'])->toBeFalse()->and(collect($saved)->firstWhere('key', 'hero')['caption'])->toBe('Welcome');

    $other = Host::factory()->create(['status' => 'approved']);
    $other->user->assignRole('host');
    $this->actingAs($other->user)->post(route('host.tour.scenes', $island), ['scenes' => ['hero' => ['order' => 1]]])->assertForbidden();
});

it('gives the story its own script file, so no other page downloads the scroll libraries', function () {
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
    $imports = [...($manifest['resources/js/app.js']['imports'] ?? []), ...($manifest['resources/js/app.js']['dynamicImports'] ?? [])];

    expect($manifest)->toHaveKey('resources/js/story.js')->and($imports)->not->toContain('resources/js/story.js');
    $this->get(route('islands.show', storyIsland()->slug))->assertOk()->assertDontSee('story-', false)->assertSee('Explore the story');
});

it('lists story pages in the sitemap and sets a story canonical page title', function () {
    $on = storyIsland();
    $off = Island::factory()->create(['status' => 'live', 'story_enabled' => false]);

    $this->artisan('sitemap:generate')->assertSuccessful();
    $xml = file_get_contents(public_path('sitemap.xml'));

    expect($xml)->toContain(route('islands.story', $on->slug))->not->toContain(route('islands.story', $off->slug));
    $this->get(route('islands.story', $on->slug))->assertSee('Island Story', false);
});
