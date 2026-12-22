<?php

use App\Actions\Islands\ImportPack;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\Islands\Tables\IslandsTable;
use App\Jobs\ImportIslandPackJob;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Storage::fake('local');
    Storage::fake('public');
});

it('imports a zipped pack as drafts with photos, for the chosen broker, and ignores paths that climb out', function () {
    $broker = Host::factory()->create(['is_broker' => true]);
    ob_start();
    imagejpeg(imagecreatetruecolor(1200, 800));
    $photo = ob_get_clean();

    Storage::disk('local')->makeDirectory('imports');
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path('imports/pack.zip'), ZipArchive::CREATE);
    $zip->addFromString('kit/islands.csv', "title,country_code,asset_source,permission_date\nPack Cay,PH,broker_feed,2026-01-15\n");
    $zip->addFromString('kit/photos/pack-cay/one.jpg', $photo);
    $zip->addFromString('kit/photos/pack-cay/../../../evil.jpg', $photo);
    $zip->addFromString('kit/shell.php', '<?php echo 1;');
    $zip->close();

    (new ImportIslandPackJob('imports/pack.zip', $broker->id))->handle(app(ImportPack::class));

    $island = Island::sole();
    expect($island->status)->toBe('draft')->and($island->host_id)->toBe($broker->id)->and($island->getMedia('photos'))->toHaveCount(1)
        ->and(Storage::disk('local')->exists('imports/pack.zip'))->toBeFalse()
        ->and(Storage::disk('local')->exists('imports/pack.zip'))->toBeFalse(); // the report and the unpacked folder remain
});

it('refuses a row that does not say who gave permission', function () {
    $folder = storage_path('framework/testing/pack-'.uniqid());
    mkdir($folder, 0700, true);
    file_put_contents($folder.'/islands.csv', "title,country_code\nNo Papers Cay,PH\n");

    $report = app(ImportPack::class)->run($folder, true);

    expect($report['summary']['error'])->toBe(1)->and(Island::count())->toBe(0);
});

it('publishes in one go only the listings that have a broker and an agreement', function () {
    $broker = Host::factory()->create(['is_broker' => true]);
    $agreed = Island::factory()->create(['status' => 'draft', 'host_id' => $broker->id, 'asset_source' => 'broker_feed', 'permission_date' => '2026-01-15', 'published_at' => null]);
    $waiting = Island::factory()->create(['status' => 'draft', 'host_id' => null, 'asset_source' => null, 'permission_date' => null]);

    [$done, $skipped] = IslandsTable::publishMany(Island::query()->get());

    expect([$done, $skipped])->toBe([1, 1])->and($agreed->fresh()->status)->toBe('live')->and($agreed->fresh()->published_at)->not->toBeNull()->and($waiting->fresh()->status)->toBe('draft');
});

it('fills in a waiting draft from the broker pack instead of skipping it', function () {
    $broker = Host::factory()->create(['is_broker' => true]);
    $draft = Island::factory()->create(['status' => 'draft', 'host_id' => null, 'country_code' => 'PH', 'title' => ['en' => 'Waiting Cay'], 'asset_source' => null, 'permission_date' => null]);
    $folder = storage_path('framework/testing/pack-'.uniqid());
    mkdir($folder.'/photos/waiting-cay', 0700, true);
    file_put_contents($folder.'/islands.csv', "title,country_code,asset_source,permission_date\nWaiting Cay,PH,broker_feed,2026-01-15\n");
    ob_start();
    imagejpeg(imagecreatetruecolor(1200, 800));
    file_put_contents($folder.'/photos/waiting-cay/one.jpg', ob_get_clean());

    $report = app(ImportPack::class)->run($folder, true, $broker->id);

    $draft->refresh();
    expect($report['summary']['updated'])->toBe(1)->and(Island::count())->toBe(1)->and($draft->host_id)->toBe($broker->id)
        ->and($draft->status)->toBe('draft')->and($draft->getMedia('photos'))->toHaveCount(1)->and(substr((string) $draft->permission_date, 0, 10))->toBe('2026-01-15');
});

it('reads picture names from photo_1, photo_2 columns out of one photos folder', function () {
    $broker = Host::factory()->create(['is_broker' => true]);
    ob_start();
    imagejpeg(imagecreatetruecolor(900, 600));
    $photo = ob_get_clean();
    Storage::disk('local')->makeDirectory('imports');
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path('imports/flat.zip'), ZipArchive::CREATE);
    $zip->addFromString('islands.csv', "title,country_code,photo_count,photo_1,photo_2,photo_3\nFlat Cay,PH,3,Boogee-1.jpg,Boogee 2.jpg,missing.jpg\n");
    $zip->addFromString('photos/Boogee-1.jpg', $photo);
    $zip->addFromString('photos/Boogee 2.jpg', $photo);
    $zip->addFromString('photos/not-listed.jpg', $photo);
    $zip->close();

    (new ImportIslandPackJob('imports/flat.zip', $broker->id, '2026-01-15'))->handle(app(ImportPack::class));

    expect(Island::sole()->getMedia('photos'))->toHaveCount(2)->and(Island::sole()->status)->toBe('draft');
});

it('takes the CSV and a ZIP of loose pictures as two files, and adds photos one island at a time', function () {
    $broker = Host::factory()->create(['is_broker' => true]);
    ob_start();
    imagejpeg(imagecreatetruecolor(900, 600));
    $photo = ob_get_clean();
    Storage::disk('local')->put('imports/two.csv', "title,country_code,photo_1,photo_2\nOne Cay,PH,a.jpg,b.jpg\nTwo Cay,FJ,c.jpg,\n");
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path('imports/pics.zip'), ZipArchive::CREATE);
    foreach (['island-photos/a.jpg', 'island-photos/b.jpg', 'c.jpg'] as $name) {
        $zip->addFromString($name, $photo);
    }
    $zip->close();

    expect(app(ImportPack::class)->pictureNames(Storage::disk('local')->path('imports/pics.zip')))->toHaveCount(3);

    (new ImportIslandPackJob('imports/pics.zip', $broker->id, '2026-01-15', 'imports/two.csv'))->handle(app(ImportPack::class));

    $counts = Island::with('media')->get()->mapWithKeys(fn ($i) => [$i->getTranslation('title', 'en') => $i->getMedia('photos')->count()]);
    expect($counts->all())->toBe(['One Cay' => 2, 'Two Cay' => 1])->and(Storage::disk('local')->exists('imports/two.csv'))->toBeFalse();
});

it('checks a ZIP already on the server without removing it', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $broker = Host::factory()->create(['is_broker' => true]);
    ob_start();
    imagejpeg(imagecreatetruecolor(900, 600));
    $photo = ob_get_clean();
    Storage::disk('local')->makeDirectory('imports/inbox');
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path('imports/inbox/big.zip'), ZipArchive::CREATE);
    $zip->addFromString('islands.csv', "title,country_code,photo_1\nInbox Cay,PH,a.jpg\n");
    $zip->addFromString('photos/a.jpg', $photo);
    $zip->close();

    Livewire\Livewire::actingAs($admin)->test(ListIslands::class)
        ->callAction('pack', ['stored' => 'imports/inbox/big.zip', 'host_id' => $broker->id, 'agreed_on' => '2026-01-15', 'dry_run' => true])
        ->assertHasNoActionErrors();

    expect(Storage::disk('local')->exists('imports/inbox/big.zip'))->toBeTrue()->and(Island::count())->toBe(0);
});

it('publishes and hides one listing from its row', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $broker = Host::factory()->create();
    $ready = Island::factory()->create(['status' => 'draft', 'host_id' => $broker->id, 'asset_source' => 'broker_feed', 'permission_date' => '2026-01-15']);
    $unready = Island::factory()->create(['status' => 'draft', 'host_id' => null, 'asset_source' => null, 'permission_date' => null]);
    $page = Livewire\Livewire::actingAs($admin)->test(ListIslands::class);

    $page->callTableAction('publishOne', $ready);
    expect($ready->fresh()->status)->toBe('live');
    $page->callTableAction('publishOne', $ready->fresh());
    expect($ready->fresh()->status)->toBe('paused');
    $page->callTableAction('publishOne', $unready);
    expect($unready->fresh()->status)->toBe('draft');
    $page->assertTableColumnExists('status');
});

it('does not let in-page navigation open a gallery photo as a web page', function () {
    $island = Island::factory()->create(['status' => 'live']);
    ob_start();
    imagejpeg(imagecreatetruecolor(900, 600));
    $island->addMedia(UploadedFile::fake()->createWithContent('a.jpg', ob_get_clean()))->toMediaCollection('photos');

    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('hx-boost="false" data-thumb=', false)->assertSee('class="glightbox', false);
});

it('lets only staff preview the story of a hidden draft', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $island = Island::factory()->create(['status' => 'draft', 'story_enabled' => false]);

    $this->get(route('islands.story', $island->slug))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('islands.story', $island->slug))->assertNotFound();
    $this->actingAs($admin)->get(route('islands.story', $island->slug))->assertOk();
});

it('never shows a private listing to the next visitor from the page cache', function () {
    $island = Island::factory()->create(['status' => 'live', 'is_private' => true, 'title' => ['en' => 'Secret Cay']]);
    $this->get(URL::temporarySignedRoute('islands.private', now()->addDay(), ['island' => $island]));
    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('Secret Cay');

    $this->flushSession();
    $this->get(route('islands.show', $island->slug))->assertNotFound();
});

it('offers the story view on a new listing by default', function () {
    expect((new Island)->story_enabled)->toBeTrue();
});

it('shows a photo for every trending destination, not only the countries listed last', function () {
    $photo = function (Island $island) {
        ob_start();
        imagejpeg(imagecreatetruecolor(900, 600));
        $island->addMedia(UploadedFile::fake()->createWithContent($island->id.'.jpg', ob_get_clean()))->toMediaCollection('photos');

        return $island;
    };
    $older = $photo(Island::factory()->create(['status' => 'live', 'country_code' => 'FJ']));
    foreach (range(1, 61) as $n) {
        Island::factory()->create(['status' => 'live', 'country_code' => 'PH']);
    }
    $photo(Island::where('country_code', 'PH')->first());

    $this->get('/')->assertOk()->assertSee($older->getFirstMediaUrl('photos', 'card'), false);
});
