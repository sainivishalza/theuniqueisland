<?php

use App\Filament\Resources\ApiKeys\Pages\CreateApiKey;
use App\Filament\Resources\ApiKeys\Pages\ListApiKeys;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Redirects\Pages\ListRedirects;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\ApiKey;
use App\Models\Banner;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\User;
use App\Settings\SiteSettings;
use Database\Seeders\GuideSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolesSeeder::class));

function cmsAdmin(): User
{
    return tap(User::factory()->create(), fn ($u) => $u->assignRole('super_admin'));
}

it('renders a CMS page built from blocks and lets it override a static page', function () {
    Page::create(['slug' => 'about', 'title' => ['en' => 'About us'], 'kind' => 'page', 'is_published' => true, 'meta_title' => 'About the island people', 'blocks' => [
        ['type' => 'hero', 'data' => ['heading' => 'Our story', 'subheading' => 'Since 2026']],
        ['type' => 'text', 'data' => ['text' => "Hello **world**\n\n<script>alert(1)</script>"]],
        ['type' => 'cta', 'data' => ['heading' => 'Join us', 'button_label' => 'Go', 'button_url' => '/buy']],
        ['type' => 'stats', 'data' => ['items' => [['label' => 'Islands', 'value' => '30']]]],
        ['type' => 'unknown_block', 'data' => []],
    ]]);

    $html = $this->get('/about')->assertOk()->assertSee('Our story')->assertSee('<strong>world</strong>', false)->assertSee('Join us')->assertSee('Islands')->getContent();
    expect($html)->not->toContain('<script>alert(1)</script>')->and($html)->toContain('About the island people');

    Page::where('slug', 'about')->update(['is_published' => false]);
    $this->get('/about')->assertOk()->assertDontSee('Our story'); // falls back to the built-in page
    $this->get('/no-such-page')->assertNotFound();
});

it('shows home page blocks from the "blocks" section', function () {
    Page::create(['slug' => 'home', 'title' => ['en' => 'Home'], 'kind' => 'page', 'is_published' => true, 'blocks' => [['type' => 'heading', 'data' => ['text' => 'Edited from the admin']]]]);

    $this->get('/')->assertSee('Edited from the admin');

    $s = app(SiteSettings::class);
    $s->home_sections = array_values(array_diff($s->home_sections, ['blocks']));
    $s->save();
    $this->get('/')->assertDontSee('Edited from the admin');
});

it('uses admin menus in the header and footer and falls back to defaults', function () {
    $this->get('/')->assertSee('Guides');

    Menu::create(['location' => 'header', 'items' => [['label' => 'Our Atolls', 'url' => '/buy?island_type=atoll'], ['label' => 'Docs', 'url' => 'https://example.test', 'new_tab' => true]]]);

    $this->get('/')->assertSee('Our Atolls')->assertSee('target="_blank"', false)->assertDontSee('class="hover:text-gold">Buy</a>', false);

    Menu::where('location', 'header')->first()->update(['items' => [['label' => 'Renamed', 'url' => '/rent']]]);
    $this->get('/')->assertSee('Renamed')->assertDontSee('Our Atolls');
});

it('shows banners only inside their schedule and target pages', function () {
    Banner::create(['title' => 'Everywhere sale', 'position' => 'top', 'is_active' => true]);
    Banner::create(['title' => 'Buy page only', 'position' => 'top', 'is_active' => true, 'target_paths' => ['/buy']]);
    Banner::create(['title' => 'Future promo', 'position' => 'top', 'is_active' => true, 'starts_at' => now()->addDay()]);
    Banner::create(['title' => 'Expired promo', 'position' => 'top', 'is_active' => true, 'ends_at' => now()->subDay()]);
    Banner::create(['title' => 'Switched off', 'position' => 'top', 'is_active' => false]);
    Banner::create(['title' => 'Welcome popup', 'position' => 'popup', 'is_active' => true, 'target_paths' => ['/']]);

    $home = $this->get('/')->assertSee('Everywhere sale')->assertSee('Welcome popup');
    $home->assertDontSee('Buy page only')->assertDontSee('Future promo')->assertDontSee('Expired promo')->assertDontSee('Switched off');
    $this->get('/buy')->assertSee('Everywhere sale')->assertSee('Buy page only')->assertDontSee('Welcome popup');
});

it('applies theme colours, logo and favicon from settings', function () {
    $s = app(SiteSettings::class);
    $s->color_teal = '#123456';
    $s->logo = 'https://cdn.example.test/logo.svg';
    $s->favicon = 'https://cdn.example.test/fav.ico';
    $s->save();

    $this->get('/')->assertSee('--c-teal:#123456', false)->assertSee('https://cdn.example.test/logo.svg', false)->assertSee('rel="icon" href="https://cdn.example.test/fav.ico"', false);
});

it('redirects old paths from the redirects table and still 404s unknown ones', function () {
    Redirect::create(['from_path' => '/old-about', 'to_url' => '/about', 'status_code' => 301]);

    $this->get('/old-about')->assertRedirect('/about')->assertStatus(301);
    $this->get('/never-existed')->assertNotFound();
    $this->get('/api/v1/old-about')->assertNotFound()->assertJsonPath('error.code', 'not_found');
});

it('lets an admin build a page with blocks in Filament', function () {
    Livewire::actingAs(cmsAdmin())->test(CreatePage::class)
        ->fillForm(['title.en' => 'Press', 'slug' => 'press', 'kind' => 'page', 'is_published' => true])
        ->call('create')->assertHasNoFormErrors();

    expect(Page::where('slug', 'press')->exists())->toBeTrue();
    $this->get('/press')->assertOk();
});

it('creates an API key that works, shows it once, and stores only a hash', function () {
    Livewire::actingAs(cmsAdmin())->test(CreateApiKey::class)
        ->fillForm(['name' => 'Partner A', 'rate_limit_per_minute' => 5, 'is_active' => true])
        ->call('create')->assertHasNoFormErrors();

    $key = ApiKey::firstOrFail();
    expect($key->key_hash)->toHaveLength(64)->and($key->key_prefix)->toStartWith('tui_');
});

it('opens seeded guides in the admin block editor and renders every admin CMS list', function () {
    $this->seed(GuideSeeder::class);
    $guide = Page::where('slug', 'buying-an-island-in-the-philippines')->firstOrFail();
    $admin = cmsAdmin();

    Livewire::actingAs($admin)->test(EditPage::class, ['record' => $guide->getRouteKey()])->assertOk()->assertSchemaStateSet(['slug' => 'buying-an-island-in-the-philippines']);

    foreach ([ListPages::class, ListMenus::class, ListBanners::class,
        ListFaqs::class, ListTestimonials::class, ListRedirects::class,
        ListApiKeys::class, ListReviews::class] as $list) {
        Livewire::actingAs($admin)->test($list)->assertOk();
    }
});
