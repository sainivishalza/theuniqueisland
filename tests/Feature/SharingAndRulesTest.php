<?php

use App\Models\Island;
use App\Models\Page;
use App\Settings\SiteSettings;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(CountrySeeder::class));

it("shows the country's part of the ownership guide on its page, and only that part", function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH']);
    Page::create(['slug' => 'can-foreigners-buy-an-island', 'kind' => 'guide', 'is_published' => true, 'title' => ['en' => 'Can foreigners buy an island?'], 'blocks' => [
        ['type' => 'heading', 'data' => ['text' => 'Philippines']], ['type' => 'text', 'data' => ['text' => 'Lease only here. <script>x()</script>']],
        ['type' => 'heading', 'data' => ['text' => 'Fiji']], ['type' => 'text', 'data' => ['text' => 'Another country rule']],
    ]]);

    $this->get('/countries/ph')->assertOk()->assertSee('Lease only here')->assertDontSee('Another country rule')->assertDontSee('<script>x()', false);
});

it('gives the home page a sharing picture when a hero picture is set', function () {
    app(SiteSettings::class)->fill(['hero_image' => 'https://example.test/hero.jpg'])->save();

    $this->get('/')->assertOk()->assertSee('<meta property="og:image" content="https://example.test/hero.jpg">', false);
});

it('shows the guide and the country rule in the visitor language when a translation exists', function () {
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH']);
    $blocks = fn (string $text) => [['type' => 'heading', 'data' => ['text' => 'Philippines']], ['type' => 'text', 'data' => ['text' => $text]]];
    Page::create(['slug' => 'can-foreigners-buy-an-island', 'kind' => 'guide', 'is_published' => true, 'title' => ['en' => 'Can foreigners buy an island?'], 'blocks' => $blocks('English rule')]);
    Page::create(['slug' => 'can-foreigners-buy-an-island--es', 'kind' => 'language', 'is_published' => true, 'title' => ['en' => 'Título español'], 'blocks' => $blocks('Regla en español')]);

    $this->withSession(['locale' => 'es'])->get('/guides/can-foreigners-buy-an-island')->assertOk()->assertSee('Regla en español')->assertSee('Título español')->assertDontSee('English rule');
    $this->withSession(['locale' => 'es'])->get('/countries/ph')->assertSee('Regla en español');
    $this->withSession(['locale' => 'fr'])->get('/guides/can-foreigners-buy-an-island')->assertSee('English rule');
    $this->get('/guides/can-foreigners-buy-an-island--es')->assertNotFound();
});
