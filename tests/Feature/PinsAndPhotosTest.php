<?php

use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('places an approximate pin only on the named listing that has none', function () {
    $migration = require database_path('migrations/2027_02_02_100000_approximate_pins.php');
    $bare = Island::factory()->create(['title' => ['en' => 'Bare Cay'], 'lat' => null, 'lng' => null]);
    $pinned = Island::factory()->create(['title' => ['en' => 'Pinned Cay'], 'lat' => 1, 'lng' => 2]);
    $migration::place([[$bare->id, 'Bare Cay', 10.5, 20.5], [$pinned->id, 'Pinned Cay', 10.5, 20.5], [$bare->id + 999, 'Nobody', 1, 1]]);

    expect((float) $bare->fresh()->lat)->toBe(10.5)->and($bare->fresh()->pin_approximate)->toBeTrue()
        ->and((float) $pinned->fresh()->lat)->toBe(1.0)->and($pinned->fresh()->pin_approximate)->toBeFalse();

    $bare->fresh()->update(['lat' => 11]);
    expect($bare->fresh()->pin_approximate)->toBeFalse();
});

it('says when a pin is approximate and keeps it out of the search engine data', function () {
    $island = Island::factory()->create(['status' => 'live', 'lat' => 10, 'lng' => 20]);
    $island->forceFill(['pin_approximate' => true])->save();

    $this->get('/island/'.$island->slug)->assertOk()->assertSee('Approximate location')->assertDontSee('GeoCoordinates', false)->assertDontSee('Fly to the island');
});

it('shows a listing photo above the About page only when that listing is live', function () {
    Storage::fake('public');
    $this->get('/about')->assertOk()->assertDontSee('Photo:');
    $island = Island::factory()->create(['status' => 'live', 'slug' => 'isla-guardiamarina-zanartu-and-islotes-san-andres-w6p6f', 'title' => ['en' => 'Green Isle']]);
    $island->addMedia(UploadedFile::fake()->image('a.jpg', 900, 600))->toMediaCollection('photos');
    $this->get('/about')->assertOk()->assertSee('Photo: Green Isle');
});
