<?php

use App\Models\Menu;
use App\Models\User;
use App\Settings\SiteSettings;
use App\Support\PageCache;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('takes the home page words from Site settings and falls back to the built-in ones', function () {
    $this->get('/')->assertSee('Find an island of your own.');

    $settings = app(SiteSettings::class);
    $settings->hero_title = 'Islands with papers you can read';
    $settings->host_cta_title = 'Tell us about your island';
    $settings->hero_image = '/storage/hero.jpg';
    $settings->save();

    $this->get('/?v=2')->assertSee('Islands with papers you can read')->assertSee('Tell us about your island')->assertSee('/storage/hero.jpg', false)->assertDontSee('Find an island of your own.');
});

it('builds the footer from three menus the admin can replace', function () {
    $this->get('/faq')->assertSee('Buy with care')->assertSee('Company')->assertSee('How we verify')->assertSee('Terms');

    Menu::create(['location' => 'footer_company', 'items' => [['label' => 'Press office', 'url' => '/press']]]);
    app(PageCache::class)::flush();

    $this->get('/faq?v=2')->assertSee('Press office');
});

it('opens every admin screen', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->actingAs($admin);

    foreach (Filament\Facades\Filament::getPanel('admin')->getResources() as $resource) {
        $this->get($resource::getUrl('index', panel: 'admin'))->assertOk();
    }
    $this->get('/admin/manage-site')->assertOk();
});
