<?php

use App\Models\Island;
use App\Settings\SiteSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Storage::fake('public');
});

/** How many nearly white points sit in the lower right corner of a plain dark photo. */
function whiteInCorner(string $path): int
{
    $image = imagecreatefromwebp($path);
    $found = 0;
    for ($x = (int) (imagesx($image) * 0.6); $x < imagesx($image); $x += 2) {
        for ($y = (int) (imagesy($image) * 0.85); $y < imagesy($image); $y += 2) {
            $found += ((imagecolorat($image, $x, $y) >> 16) & 255) > 180 ? 1 : 0;
        }
    }

    return $found;
}

function darkPhoto(): UploadedFile
{
    $image = imagecreatetruecolor(2600, 1600);
    ob_start();
    imagejpeg($image, null, 90);

    return UploadedFile::fake()->createWithContent('dark.jpg', ob_get_clean());
}

it('scales photos down to the chosen size, never up', function () {
    $island = Island::factory()->create();
    $media = $island->addMedia(darkPhoto())->toMediaCollection('photos');
    expect(getimagesize($media->getPath('hero'))[0])->toBe(1920);

    $settings = app(SiteSettings::class);
    $settings->photo_max_width = 3840;
    $settings->save();
    $media = $island->addMedia(darkPhoto())->toMediaCollection('photos');
    expect(getimagesize($media->getPath('hero'))[0])->toBe(2600);
});

it('watermarks the web copies only when switched on, and leaves the original clean', function () {
    $island = Island::factory()->create();
    $plain = $island->addMedia(darkPhoto())->toMediaCollection('photos');
    expect(whiteInCorner($plain->getPath('card')))->toBe(0);

    $settings = app(SiteSettings::class);
    $settings->watermark_enabled = true;
    $settings->watermark_text = 'The Unique Island';
    $settings->save();
    $marked = $island->addMedia(darkPhoto())->toMediaCollection('photos');

    expect(whiteInCorner($marked->getPath('card')))->toBeGreaterThan(10)->and(whiteInCorner($marked->getPath('hero')))->toBeGreaterThan(10)
        ->and(md5_file($marked->getPath()))->toBe(md5_file($plain->getPath()));
});
