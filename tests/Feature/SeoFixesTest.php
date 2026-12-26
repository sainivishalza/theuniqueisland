<?php

use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets search and the main AI assistant crawlers in, and still keeps other training crawlers out', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->not->toContain('PerplexityBot')->not->toContain('User-agent: GPTBot')->not->toContain('User-agent: ClaudeBot')->not->toContain('User-agent: Google-Extended')
        ->toContain('User-agent: CCBot')->toContain('Disallow: /admin');
});

it('points canonical, og:url and each language at the same page, keeping the country filter', function () {
    $this->seed(CountrySeeder::class);

    $this->get('/buy?country=PH&page=1&lang=es')->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/buy').'?country=PH&amp;lang=es">', false)
        ->assertSee('<meta property="og:url" content="'.url('/buy').'?country=PH&amp;lang=es">', false)
        ->assertSee('hreflang="tl" href="'.url('/buy').'?country=PH&amp;lang=fil"', false)
        ->assertSee('hreflang="x-default" href="'.url('/buy').'?country=PH"', false)
        ->assertDontSee('rel="alternate" hreflang="fil"', false);
});

it('writes working language links in the sitemap for addresses that already have a query', function () {
    $this->seed(CountrySeeder::class);
    Island::factory()->create(['status' => 'live', 'country_code' => 'PH']);
    $path = public_path('sitemap.xml');
    $before = is_file($path) ? file_get_contents($path) : null;

    $this->artisan('sitemap:generate')->assertSuccessful();
    $xml = file_get_contents($path);
    $before === null ? unlink($path) : file_put_contents($path, $before);

    expect($xml)->toContain('country=PH&amp;lang=es')->not->toContain('country=PH?lang=')->toContain('hreflang="tl"');
});

it('gives the plain pages their own description', function () {
    foreach (['/about' => 'Who runs The Unique Island', '/contact' => 'Ask The Unique Island about', '/privacy' => 'protects your personal information', '/terms' => 'The terms for using'] as $path => $text) {
        $this->get($path)->assertOk()->assertSee($text);
    }
});
