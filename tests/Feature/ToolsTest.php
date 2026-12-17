<?php

use App\Exports\ArrayExport;
use App\Exports\IslandsExport;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\ScrapeQueues\Pages\ListScrapeQueues;
use App\Models\Host;
use App\Models\Island;
use App\Models\ScrapeQueue;
use App\Models\User;
use App\Support\IslandImporter;
use App\Support\LeadImporter;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Storage::fake('local');
});

function csvFile(array $rows, ?array $headings = null): string
{
    $path = tempnam(sys_get_temp_dir(), 'imp').'.csv';
    $fh = fopen($path, 'w');
    fputcsv($fh, $headings ?? IslandImporter::COLUMNS);
    foreach ($rows as $r) {
        fputcsv($fh, $r);
    }
    fclose($fh);

    return $path;
}

function importAdmin(): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
}

// ================= island import / export =================

it('checks a file without importing, then imports clean rows as drafts', function () {
    $file = csvFile([
        ['Coral Key', 'PH', 'sale', 'Palawan', '10.5123', '119.2051', '12.5', 'ocean', 'torrens_title', '450000', 'USD', '', '', 'Own words.', 'https://example.com/coral'],
        ['Blue Lagoon Cay', 'FJ', 'rent', 'Yasawa', '-17.021', '177.331', '3', 'atoll', 'leasehold', '', '', '900', 'USD', '', ''],
    ]);

    $dry = app(IslandImporter::class)->run($file, dryRun: true);
    expect($dry['summary'])->toMatchArray(['valid' => 2, 'created' => 0, 'error' => 0, 'duplicate' => 0])->and(Island::count())->toBe(0);

    $host = Host::factory()->create();
    $real = app(IslandImporter::class)->run($file, dryRun: false, hostId: $host->id);
    expect($real['summary'])->toMatchArray(['created' => 2]);

    $coral = Island::where('country_code', 'PH')->first();
    expect($coral->status)->toBe('draft')->and($coral->host_id)->toBe($host->id)->and($coral->getTranslation('title', 'en'))->toBe('Coral Key')
        ->and($coral->sale_price)->toBe('450000.00')->and($coral->is_demo)->toBeFalse();
    expect(Island::where('country_code', 'FJ')->first()->listing_type)->toBe('rent')->and(Island::where('status', 'live')->count())->toBe(0);
});

it('reports row errors with reasons and skips them', function () {
    $file = csvFile([
        ['', 'PH', 'sale', '', '', '', '', '', '', '', '', '', '', '', ''],                 // no title
        ['Nowhere', 'ZZ', 'sale', '', '', '', '', '', '', '', '', '', '', '', ''],            // unknown country
        ['Bad Numbers', 'PH', 'lease', '', '95', '', '-4', 'volcano', '', 'abc', '', '', '', '', 'not a url'],
        ['Fine Island', 'PH', 'sale', '', '', '', '', '', '', '100000', 'USD', '', '', '', ''],
        [''],                                                                                // blank line is ignored
    ]);

    $r = app(IslandImporter::class)->run($file, dryRun: false);

    expect($r['summary'])->toMatchArray(['created' => 1, 'error' => 3])->and(Island::count())->toBe(1);
    $messages = collect($r['rows'])->where('status', 'error')->pluck('message')->implode(' | ');
    expect($messages)->toContain('title')->toContain('country')->toContain('listing type')->toContain('lng');
    expect(collect($r['rows'])->firstWhere('title', 'Bad Numbers')['row'])->toBe(4); // heading is row 1
});

it('detects duplicates by title+country and by place, in the database and within the file', function () {
    Island::factory()->create(['title' => ['en' => 'Coral Key'], 'country_code' => 'PH', 'lat' => 10.51, 'lng' => 119.2]);

    $file = csvFile([
        ['coral   KEY island', 'PH', 'sale', '', '', '', '', '', '', '100000', 'USD', '', '', '', ''],          // same title (case, spacing, "island")
        ['Totally Different', 'PH', 'sale', '', '10.5149', '119.2049', '', '', '', '100000', 'USD', '', '', '', ''], // same ~1 km spot
        ['Coral Key', 'FJ', 'sale', '', '', '', '', '', '', '100000', 'USD', '', '', '', ''],                  // other country: fine
        ['Palm Cay', 'FJ', 'sale', '', '-17.5', '178.1', '', '', '', '100000', 'USD', '', '', '', ''],
        ['Palm Cay Two', 'FJ', 'sale', '', '-17.501', '178.099', '', '', '', '100000', 'USD', '', '', '', ''], // near row above, in file
    ]);

    $r = app(IslandImporter::class)->run($file, dryRun: false);

    expect($r['summary'])->toMatchArray(['created' => 2, 'duplicate' => 3])->and(Island::count())->toBe(3);
    expect(collect($r['rows'])->where('status', 'duplicate')->pluck('message')->implode(' '))->toContain('Already exists')->toContain('earlier in this file');
});

it('exports islands in the import format and the template round-trips', function () {
    Island::factory()->create(['title' => ['en' => 'Export Me'], 'country_code' => 'PH', 'lat' => 1.5, 'lng' => 2.5, 'is_demo' => true]);
    Island::factory()->create(['title' => ['en' => 'Second'], 'country_code' => 'FJ']);

    Excel::store(new IslandsExport, 'out.csv', 'local', ExcelWriter::CSV);
    $csv = Storage::disk('local')->get('out.csv');
    expect($csv)->toContain('title')->toContain('Export Me')->toContain('slug')->toContain('is_demo')->toContain('Second');

    Excel::store(new ArrayExport(IslandImporter::COLUMNS, IslandImporter::EXAMPLES), 'tpl.csv', 'local', ExcelWriter::CSV);
    $r = app(IslandImporter::class)->run(Storage::disk('local')->path('tpl.csv'), dryRun: true);
    expect($r['summary'])->toMatchArray(['valid' => 2, 'error' => 0]); // the shipped examples are valid
});

it('imports an Excel (.xlsx) file too', function () {
    Excel::store(new ArrayExport(IslandImporter::COLUMNS, IslandImporter::EXAMPLES), 'tpl.xlsx', 'local');

    $r = app(IslandImporter::class)->run(Storage::disk('local')->path('tpl.xlsx'), dryRun: false);

    expect($r['summary']['created'])->toBe(2);
});

it('runs the import from the admin screen and serves a signed, admin-only report', function () {
    $admin = importAdmin();
    $file = UploadedFile::fake()->createWithContent('islands.csv', file_get_contents(csvFile([
        ['Admin Import Cay', 'PH', 'sale', '', '', '', '', '', '', '100000', 'USD', '', '', '', ''],
        ['', 'PH', 'sale', '', '', '', '', '', '', '', '', '', '', '', ''],
    ])));
    Livewire::actingAs($admin)->test(ListIslands::class)
        ->callAction('import', ['file' => $file, 'dry_run' => false, 'host_id' => null])->assertNotified();

    expect(Island::where('status', 'draft')->count())->toBe(1);
    expect(Storage::disk('local')->allFiles('imports'))->toHaveCount(1); // only the report remains: the upload is removed after processing
    $report = collect(Storage::disk('local')->files('imports/reports'))->first();
    expect($report)->not->toBeNull()->and(Storage::disk('local')->get($report))->toContain('Admin Import Cay')->toContain('error');

    $name = basename($report);
    $url = URL::temporarySignedRoute('admin.import-report', now()->addHour(), ['file' => $name]);
    $this->actingAs($admin)->get($url)->assertOk();
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs($admin)->get(route('admin.import-report', ['file' => $name]))->assertForbidden(); // unsigned
    $this->actingAs($admin)->get(URL::temporarySignedRoute('admin.import-report', now()->addHour(), ['file' => '..evil.csv']))->assertForbidden(); // path tricks are refused
    $this->actingAs($admin)->get(URL::temporarySignedRoute('admin.import-report', now()->addHour(), ['file' => 'missing-report.csv']))->assertNotFound();
    auth()->logout();
    $this->get($url)->assertRedirect('/login');
});

// ================= lead queue =================

it('imports only facts from approved sources and refuses the blocked ones', function () {
    $file = csvFile([
        ['theluxeguide.com', 'https://www.theluxeguide.com/island/coral-key', 'Coral Key', 'Philippines', '2500000', 'USD', '12.14', 'SECRET description text', 'https://cdn/photo.jpg'],
        ['island-seeker.com', 'https://island-seeker.com/listing/blue-cay', 'Blue Cay', 'Fiji', '', '', '', '', ''],
        ['onepropertee.com', 'https://www.onepropertee.com/island/x', 'Blocked A', 'Belize', '1', 'USD', '', '', ''],
        ['mondinion.com', 'https://sub.mondinion.com/listing/y', 'Blocked B', 'Belize', '1', 'USD', '', '', ''],
        ['example.org', 'https://example.org/island/z', 'Unapproved', 'Fiji', '1', 'USD', '', '', ''],
        ['x', 'not a url', 'Bad link', '', '', '', '', '', ''],
        ['theluxeguide.com', 'https://www.theluxeguide.com/island/coral-key', 'Coral Key again', '', '', '', '', '', ''],
    ], ['source', 'source_url', 'title', 'country', 'price', 'currency', 'size_ha', 'description', 'image']);

    $r = app(LeadImporter::class)->run($file);

    expect($r['summary'])->toMatchArray(['created' => 2, 'rejected' => 3, 'error' => 1, 'duplicate' => 1]);
    $lead = ScrapeQueue::where('source_url', 'like', '%coral-key')->first();
    expect($lead->source)->toBe('www.theluxeguide.com')->and($lead->status)->toBe('new')
        ->and($lead->facts)->toBe(['title' => 'Coral Key', 'country' => 'Philippines', 'price' => '2500000', 'currency' => 'USD', 'size_ha' => '12.14'])
        ->and(json_encode($lead->facts))->not->toContain('SECRET')->not->toContain('photo');
    expect(ScrapeQueue::where('source_url', 'like', '%onepropertee%')->orWhere('source_url', 'like', '%mondinion%')->count())->toBe(0);
    expect(collect($r['rows'])->where('status', 'rejected')->pluck('message')->implode(' '))->toContain('never be scraped')->toContain('not one of the approved');
});

it('manages leads in the admin: import, outreach text and status workflow', function () {
    $admin = importAdmin();
    $upload = UploadedFile::fake()->createWithContent('leads.csv', file_get_contents(csvFile([
        ['theluxeguide.com', 'https://www.theluxeguide.com/island/coral-key', 'Coral Key', 'Philippines', '2500000', 'USD', '12.14'],
    ], ['source', 'source_url', 'title', 'country', 'price', 'currency', 'size_ha'])));

    $page = Livewire::actingAs($admin)->test(ListScrapeQueues::class);
    $page->callAction('import', ['file' => $upload])->assertNotified();
    $lead = ScrapeQueue::firstOrFail();

    $page->assertCanSeeTableRecords([$lead])
        ->assertTableActionExists('outreach');
    $text = view('admin.outreach', ['lead' => $lead])->render();
    expect($text)->toContain('Coral Key')->toContain('host/become')->toContain('rather not be contacted')->not->toContain('SECRET');
    $page->callTableAction('contacted', $lead);
    expect($lead->fresh()->status)->toBe('contacted');
    $page->callTableAction('permission', $lead);
    expect($lead->fresh()->status)->toBe('permission');
    $page->assertTableActionHidden('contacted', $lead->fresh());
});

it('never lets a scraped lead appear on the public site', function () {
    ScrapeQueue::create(['source' => 'theluxeguide.com', 'source_url' => 'https://www.theluxeguide.com/island/secret-lead', 'facts' => ['title' => 'Secret Lead Island'], 'status' => 'permission']);

    $this->get('/islands')->assertOk()->assertDontSee('Secret Lead Island');
    $this->getJson('/api/v1/islands')->assertJsonCount(0, 'data');
    expect(Island::where('source_url', 'like', '%secret-lead%')->count())->toBe(0);
});

// ================= launch tooling =================

it('flushes the page cache and queues work from the scheduler', function () {
    config(['responsecache.cache.store' => 'array', 'responsecache.enabled' => true]);
    cache()->store('array')->put('probe', 1);

    $this->artisan('app:flush-page-cache')->expectsOutput('Guest page cache emptied.')->assertSuccessful();
    expect(cache()->store('array')->get('probe'))->toBeNull();

    $commands = collect(app(Schedule::class)->events())->map(fn ($e) => $e->command)->implode(' ');
    expect($commands)->toContain('queue:work --stop-when-empty');
});

it('ships a production env template that is safe by default', function () {
    $env = str_replace("\r", '', file_get_contents(base_path('.env.production.example'))); // Windows checkouts may have CRLF

    expect($env)->toContain('APP_ENV=production')->toContain('APP_DEBUG=false')->toContain('APP_URL=https://www.theuniqueisland.com')
        ->toContain('SESSION_SECURE_COOKIE=true')->toContain('CACHE_STORE=file')->toContain('QUEUE_CONNECTION=database')->toContain('DB_CONNECTION=mysql')
        ->not->toMatch('/^APP_KEY=.+/m')->not->toMatch('/^(DB_PASSWORD|MAIL_PASSWORD)=.+/m');
    expect(file_get_contents(base_path('.gitignore')))->toContain('.env');
});

it('redirects the real domain to https + www in .htaccess without touching other hosts', function () {
    $htaccess = file_get_contents(public_path('.htaccess'));

    expect($htaccess)->toContain('RewriteCond %{HTTP_HOST} ^(www\.)?theuniqueisland\.com$ [NC]')->toContain('RewriteRule ^ https://www.theuniqueisland.com%{REQUEST_URI} [L,R=301]');
});

it('keeps the deploy script safe: no secrets, syntax valid, never overwrites .env or storage', function () {
    $sh = file_get_contents(base_path('scripts/deploy.sh'));

    expect($sh)->toContain('set -euo pipefail')->toContain('--exclude=.env')->toContain('php artisan down')->toContain('php artisan migrate --force')
        ->toContain('app:flush-page-cache')->toContain('queue:restart')->toContain('git status --porcelain')
        ->not->toContain('rm -rf storage')->not->toMatch('/rm -rf[^\n]*\.env/')->not->toMatch('/password\s*=\s*\S+/i');
});

it('downloads the template and exports from the admin screen', function () {
    Island::factory()->create(['title' => ['en' => 'Downloadable']]);
    $page = Livewire::actingAs(importAdmin())->test(ListIslands::class);

    $page->callAction('template')->assertFileDownloaded('islands-template.csv');
    $page->callAction('export_csv')->assertFileDownloaded('islands-'.now()->format('Ymd').'.csv');
    $page->callAction('export_xlsx')->assertFileDownloaded('islands-'.now()->format('Ymd').'.xlsx');
});
