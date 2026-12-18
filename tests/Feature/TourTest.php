<?php

use App\Actions\Islands\DuplicateIsland;
use App\Models\Host;
use App\Models\Island;
use App\Models\IslandPanorama;
use App\Models\User;
use App\Rules\EquirectangularImage;
use App\Rules\GlbFile;
use App\Support\Tour;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function tourHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

function glb(int $bytes = 2048, string $magic = 'glTF', string $name = 'scan.glb'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $magic.str_repeat('0', max(0, $bytes - 4)));
}

it('accepts only 2:1 pictures of at least 2000 pixels as 360 photos', function () {
    $rule = fn ($file) => Validator::make(['i' => $file], ['i' => [new EquirectangularImage]])->passes();

    expect($rule(UploadedFile::fake()->image('a.jpg', 4000, 2000)))->toBeTrue()
        ->and($rule(UploadedFile::fake()->image('b.jpg', 4000, 3000)))->toBeFalse() // normal photo, would be stretched
        ->and($rule(UploadedFile::fake()->image('c.jpg', 1000, 500)))->toBeFalse() // too small
        ->and($rule(UploadedFile::fake()->create('d.pdf', 10, 'application/pdf')))->toBeFalse();
});

it('accepts only real .glb files up to 25 MB', function () {
    $rule = fn ($file) => Validator::make(['m' => $file], ['m' => [new GlbFile]])->passes();

    expect($rule(glb()))->toBeTrue()
        ->and($rule(glb(2048, 'MZ90')))->toBeFalse() // wrong content, right name
        ->and($rule(glb(2048, 'glTF', 'scan.gltf')))->toBeFalse() // wrong extension
        ->and($rule(glb(26 * 1024 * 1024)))->toBeFalse();
});

it('lists a view mode only when the real material exists', function () {
    $island = Island::factory()->create(['status' => 'live', 'video_url' => null, 'tour_mode' => 'none']);
    $tour = app(Tour::class);

    expect($tour->for($island)['modes'])->toBe([])->and($tour->for($island)['any'])->toBeFalse();

    $island->update(['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
    expect($tour->for($island->fresh())['modes'])->toBe(['video'])->and($tour->for($island->fresh())['video']['type'])->toBe('embed');

    $island->update(['tour_mode' => 'illustrated']);
    expect($tour->for($island->fresh())['modes'])->toBe(['video', 'illustrated']);
});

it('keeps only arrows that lead to another photo of the same island', function () {
    $island = Island::factory()->create();
    $a = $island->panoramas()->create(['label' => 'Dock']);
    $b = $island->panoramas()->create(['label' => 'Villa']);
    $foreign = Island::factory()->create()->panoramas()->create(['label' => 'Elsewhere']);

    $clean = app(Tour::class)->cleanHotspots([
        ['target' => $b->id, 'yaw' => 20, 'pitch' => 5, 'label' => '<b>Walk</b>'],
        ['target' => $foreign->id, 'yaw' => 20, 'pitch' => 5], // other island
        ['target' => $a->id, 'yaw' => 999, 'pitch' => 0],      // out of range
        ['target' => $a->id, 'yaw' => 'x', 'pitch' => 0],      // not a number
    ], $island);

    expect($clean)->toBe([['target' => $b->id, 'yaw' => 20.0, 'pitch' => 5.0, 'label' => 'Walk']]);
});

it('lets the owner add, edit and remove 360 photos and caps them at eight', function () {
    $host = tourHost();
    $island = Island::factory()->create(['host_id' => $host->id]);
    $this->actingAs($host->user);

    $this->post(route('host.tour.panoramas.store', $island), ['label' => 'The dock', 'image' => UploadedFile::fake()->image('p.jpg', 4000, 2000)])->assertSessionHasNoErrors();
    $this->post(route('host.tour.panoramas.store', $island), ['label' => 'The villa', 'image' => UploadedFile::fake()->image('q.jpg', 4000, 2000)])->assertSessionHasNoErrors();
    [$dock, $villa] = $island->panoramas()->get()->all();
    expect($island->panoramas()->count())->toBe(2)->and($dock->getFirstMedia('panorama'))->not->toBeNull()->and($dock->sort)->toBeLessThan($villa->sort);

    $this->patch(route('host.tour.panoramas.update', [$island, $dock]), [
        'label' => 'Dock at dawn', 'default_yaw' => 30, 'default_pitch' => -5,
        'hotspots' => [['target' => $villa->id, 'yaw' => 40, 'pitch' => 0, 'label' => 'To the villa'], ['target' => $dock->id, 'yaw' => 10, 'pitch' => 0]],
    ])->assertSessionHasNoErrors();
    expect($dock->fresh()->label)->toBe('Dock at dawn')->and($dock->fresh()->hotspots)->toHaveCount(1); // the arrow to itself is dropped

    $this->post(route('host.tour.panoramas.store', $island), ['label' => 'Flat', 'image' => UploadedFile::fake()->image('r.jpg', 4000, 3000)])->assertSessionHasErrors('image');

    foreach (range(3, 8) as $i) {
        $this->post(route('host.tour.panoramas.store', $island), ['label' => "P{$i}", 'image' => UploadedFile::fake()->image("p{$i}.jpg", 4000, 2000)]);
    }
    expect($island->panoramas()->count())->toBe(IslandPanorama::MAX_PER_ISLAND);
    $this->post(route('host.tour.panoramas.store', $island), ['label' => 'Ninth', 'image' => UploadedFile::fake()->image('n.jpg', 4000, 2000)])->assertSessionHasErrors('image');

    $this->delete(route('host.tour.panoramas.destroy', [$island, $villa]))->assertRedirect();
    expect($island->panoramas()->count())->toBe(7);
});

it('saves tour settings and a 3D scan, and rejects a fake scan', function () {
    $host = tourHost();
    $island = Island::factory()->create(['host_id' => $host->id]);
    $this->actingAs($host->user);

    $this->post(route('host.tour.settings', $island), ['tour_mode' => 'video', 'video_url' => 'https://vimeo.com/123456', 'story_enabled' => '1'])->assertSessionHasNoErrors();
    expect($island->fresh()->tour_mode)->toBe('video')->and($island->fresh()->story_enabled)->toBeTrue();
    $this->post(route('host.tour.settings', $island), ['tour_mode' => 'video', 'video_url' => 'http://insecure.example/x.mp4'])->assertSessionHasErrors('video_url');
    $this->post(route('host.tour.settings', $island), ['tour_mode' => 'hologram'])->assertSessionHasErrors('tour_mode');

    $this->post(route('host.tour.model.store', $island), ['model' => glb(2048, 'MZ90')])->assertSessionHasErrors('model');
    $this->post(route('host.tour.model.store', $island), ['model' => glb()])->assertSessionHasNoErrors();
    expect($island->fresh()->getFirstMedia('model'))->not->toBeNull()
        ->and(app(Tour::class)->for($island->fresh())['modes'])->toContain('illustrated')->not->toContain('scan'); // not attested as a real scan
    $island->update(['tour_mode' => 'scan']);
    expect(app(Tour::class)->for($island->fresh())['modes'])->toContain('scan')->not->toContain('illustrated');
    $this->delete(route('host.tour.model.destroy', $island));
    expect($island->fresh()->getFirstMedia('model'))->toBeNull();
});

it('keeps other hosts and visitors out of the tour page and its actions', function () {
    $owner = tourHost();
    $island = Island::factory()->create(['host_id' => $owner->id]);
    $panorama = $island->panoramas()->create(['label' => 'Dock']);
    $other = tourHost();

    $this->get(route('host.tour', $island))->assertRedirect();
    $this->actingAs($other->user);
    $this->get(route('host.tour', $island))->assertForbidden();
    $this->post(route('host.tour.settings', $island), ['tour_mode' => 'video'])->assertForbidden();
    $this->post(route('host.tour.panoramas.store', $island), ['label' => 'x', 'image' => UploadedFile::fake()->image('p.jpg', 4000, 2000)])->assertForbidden();
    $this->delete(route('host.tour.panoramas.destroy', [$island, $panorama]))->assertForbidden();
    $this->post(route('host.tour.model.store', $island), ['model' => glb()])->assertForbidden();

    // a panorama that belongs to another island cannot be reached through your own
    $mine = Island::factory()->create(['host_id' => $other->id]);
    $this->delete(route('host.tour.panoramas.destroy', [$mine, $panorama]))->assertNotFound();

    $this->actingAs($owner->user)->get(route('host.tour', $island))->assertOk()->assertSee('360 photos');
});

it('shows the tour in the API only with real material, and keeps it out of the admin edit crash', function () {
    $island = Island::factory()->create(['status' => 'live', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
    $p = $island->panoramas()->create(['label' => 'Dock']);
    $p->addMedia(UploadedFile::fake()->image('p.jpg', 4000, 2000))->toMediaCollection('panorama');

    $json = $this->getJson('/api/v1/islands/'.$island->slug)->assertOk()->json('data.tour');
    expect($json['modes'])->toBe(['panorama', 'video'])->and($json['panoramas'])->toHaveCount(1)->and($json['panoramas'][0])->toHaveKeys(['id', 'label', 'preview', 'url', 'hotspots'])->and($json['model_url'])->toBeNull();

    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->actingAs($admin)->get('/admin/islands/'.$island->id.'/edit')->assertOk()->assertSee('360 photos');
});

it('starts a duplicated island without any tour, story switch or 360 photos', function () {
    $island = Island::factory()->create(['tour_mode' => 'video', 'story_enabled' => true]);
    $island->panoramas()->create(['label' => 'Dock']);

    $copy = app(DuplicateIsland::class)($island);

    expect($copy->tour_mode)->toBe('none')->and($copy->story_enabled)->toBeFalse()->and($copy->panoramas()->count())->toBe(0);
});
