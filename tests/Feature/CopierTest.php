<?php

use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('gives copying tools a page with nothing on it, and browsers and search engines the real site', function () {
    foreach (['Mozilla/4.5 (compatible; HTTrack 3.0x; Windows 98)', 'Wget/1.21'] as $tool) {
        $this->withHeaders(['User-Agent' => $tool])->get('/faq')->assertOk()->assertSee('may not be copied')->assertDontSee('Frequently asked questions');
    }
    foreach (['Mozilla/5.0 (Windows NT 10.0) Chrome/130', 'Mozilla/5.0 (compatible; Googlebot/2.1)'] as $browser) {
        $this->withHeaders(['User-Agent' => $browser])->get('/faq')->assertOk()->assertDontSee('may not be copied');
    }
});

it('catches a program that follows the hidden link, but nobody else', function () {
    $this->withHeaders(['User-Agent' => 'SneakyBot'])->get('/faq')->assertSee('members-archive', false)->assertDontSee('may not be copied');
    $this->withHeaders(['User-Agent' => 'SneakyBot'])->get('/members-archive')->assertSee('may not be copied');
    $this->withHeaders(['User-Agent' => 'SneakyBot'])->get('/faq')->assertSee('may not be copied');
    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Firefox'])->get('/faq')->assertDontSee('may not be copied');
});
