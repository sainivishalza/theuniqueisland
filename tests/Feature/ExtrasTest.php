<?php

use App\Filament\Pages\ManageSite;
use App\Filament\Resources\IslandQuestions\Pages\ListIslandQuestions;
use App\Models\Island;
use App\Models\IslandQuestion;
use App\Models\Page;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function newsPost(array $attrs = []): Page
{
    return Page::create($attrs + ['slug' => 'big-news', 'title' => ['en' => 'Big news'], 'kind' => 'news', 'is_published' => true, 'blocks' => [['type' => 'text', 'data' => ['body' => 'We launched a thing.']]]]);
}

// ---------- news ----------

it('lists and shows published news posts, newest first, and nothing unpublished or of another kind', function () {
    newsPost(['slug' => 'old-post', 'title' => ['en' => 'Old post'], 'created_at' => now()->subDays(10)]);
    newsPost(['slug' => 'new-post', 'title' => ['en' => 'New post']]);
    newsPost(['slug' => 'draft-post', 'title' => ['en' => 'Secret draft'], 'is_published' => false]);
    Page::create(['slug' => 'a-guide', 'title' => ['en' => 'A guide'], 'kind' => 'guide', 'is_published' => true, 'blocks' => []]);

    $this->get('/news')->assertOk()->assertSeeInOrder(['New post', 'Old post'])->assertDontSee('Secret draft')->assertDontSee('A guide');
    $this->get('/news/new-post')->assertOk()->assertSee('New post')->assertSee('"@type":"NewsArticle"', false);
    $this->get('/news/draft-post')->assertNotFound();
    $this->get('/news/a-guide')->assertNotFound();
    $this->get('/news/nope')->assertNotFound();
});

it('shows a News link in the footer only when there is something to read', function () {
    Cache::forget('has_news');
    $this->get('/')->assertDontSee('>News</a>', false); // (not just "/news": the newsletter form also starts with it)

    newsPost();
    Cache::forget('has_news');
    PageCache::flush(); // the first request above was kept in the page cache
    $this->get('/')->assertSee('href="/news"', false)->assertSee('>News</a>', false);
});

// ---------- cookie-free analytics ----------

it('adds the cookie-free analytics script only when a domain is set, without needing consent', function () {
    $this->get('/')->assertDontSee('plausible.io/js', false);

    $site = app(SiteSettings::class);
    $site->plausible_domain = 'theuniqueisland.com';
    $site->save();
    PageCache::flush();

    $this->get('/')->assertSee('data-domain="theuniqueisland.com"', false)->assertSee('https://plausible.io/js/script.js', false);
    $this->get('/privacy')->assertSee('cookie-free statistics');
});

it('only accepts a plain domain name for the analytics setting', function () {
    $admin = tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));

    foreach (['"><script>alert(1)</script>', 'https://evil.test/x', 'no spaces.com'] as $bad) {
        Livewire::actingAs($admin)->test(ManageSite::class)->fillForm(['plausible_domain' => $bad])->call('save')->assertHasFormErrors(['plausible_domain']);
    }
});

// ---------- question moderation ----------

it('lets admins and moderators take a question off an island page, and only them', function () {
    $island = Island::factory()->create(['status' => 'live']);
    $question = IslandQuestion::create(['island_id' => $island->id, 'question' => 'Is it a rude question?', 'status' => 'published', 'answer' => 'Not at all.', 'answered_at' => now()]);
    $mod = tap(User::factory()->create(), fn ($u) => $u->assignRole('moderator'));

    $this->get('/island/'.$island->slug)->assertSee('Is it a rude question?');

    Livewire::actingAs($mod)->test(ListIslandQuestions::class)->assertCanSeeTableRecords([$question])->callTableAction('hide', $question);
    expect($question->fresh()->status)->toBe('hidden');
    $this->get('/island/'.$island->slug)->assertDontSee('Is it a rude question?');

    Livewire::actingAs($mod)->test(ListIslandQuestions::class)->filterTable('status', 'hidden')->assertCanSeeTableRecords([$question])->callTableAction('delete', $question);
    expect(IslandQuestion::count())->toBe(0);

    $host = User::factory()->create();
    $this->actingAs($host)->get('/admin/island-questions')->assertForbidden();
});

// ---------- printing and map ----------

it('offers printing on a comparison and ships the print and cluster styles', function () {
    $island = Island::factory()->create(['status' => 'live']);

    $this->get('/compare?i[]='.$island->slug)->assertSee('Print or save as PDF');

    $css = collect(glob(public_path('build/assets/app-*.css')))->map(fn ($f) => file_get_contents($f))->implode('');
    expect($css)->toContain('map-cluster')->toContain('@media print');
    $js = collect(glob(public_path('build/assets/app-*.js')))->map(fn ($f) => file_get_contents($f))->implode('');
    expect($js)->toContain('map-cluster');
});
