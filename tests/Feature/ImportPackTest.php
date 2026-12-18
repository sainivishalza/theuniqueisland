<?php

use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function makePack(): string
{
    $dir = sys_get_temp_dir().'/pack'.bin2hex(random_bytes(4));
    mkdir("{$dir}/photos/coral-key", 0777, true);
    mkdir("{$dir}/panoramas/coral-key", 0777, true);
    file_put_contents("{$dir}/islands.csv", implode("\n", [
        'title,country_code,listing_type,region,lat,lng,area_ha,island_type,ownership_type,sale_price,sale_currency,description,video_url,asset_source,permission_date',
        'Coral Key,PH,sale,Palawan,10.5123,119.2051,12.5,ocean,torrens_title,450000,USD,Owner supplied text.,https://youtu.be/dQw4w9WgXcQ,owner,2026-01-15',
        'No Permission Cay,PH,sale,Palawan,11.5,120.1,2,ocean,torrens_title,1000,USD,Text.,,,',
        'Bad Row,ZZ,sale,,,,,,,,,,',
    ]));
    imagejpeg(imagecreatetruecolor(1200, 800), "{$dir}/photos/coral-key/a.jpg");
    imagejpeg(imagecreatetruecolor(4000, 2000), "{$dir}/panoramas/coral-key/the-dock.jpg");
    imagejpeg(imagecreatetruecolor(4000, 3000), "{$dir}/panoramas/coral-key/flat.jpg"); // wrong shape: skipped
    file_put_contents("{$dir}/photos/coral-key/notes.jpg", 'not a picture');

    return $dir;
}

it('only checks, creating nothing, without --commit', function () {
    $dir = makePack();

    $this->artisan('islands:import-pack', ['folder' => $dir])->expectsOutputToContain('Check only')->assertFailed(); // the bad row is an error
    expect(Island::count())->toBe(0);
});

it('imports an island as a draft with photos, a 360 photo and the video link, skipping bad files and bad rows', function () {
    $dir = makePack();

    $this->artisan('islands:import-pack', ['folder' => $dir, '--commit' => true])->assertSuccessful();

    $island = Island::firstWhere('region', 'Palawan');
    expect(Island::count())->toBe(1)->and($island->status)->toBe('draft')->and($island->video_url)->toBe('https://youtu.be/dQw4w9WgXcQ')
        ->and($island->asset_source)->toBe('owner')
        ->and(Island::where('title', 'like', '%No Permission%')->exists())->toBeFalse()
        ->and($island->getMedia('photos'))->toHaveCount(1) // notes.jpg is not a picture
        ->and($island->panoramas)->toHaveCount(1)->and($island->panoramas->first()->label)->toBe('The Dock'); // flat.jpg skipped
});

it('refuses a folder without islands.csv', function () {
    $this->artisan('islands:import-pack', ['folder' => sys_get_temp_dir().'/nothing-here'])->assertFailed();
});
