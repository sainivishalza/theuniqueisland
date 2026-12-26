<?php

use App\Models\Host;
use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(CountrySeeder::class));

it('adds the site name to a page title only while the title stays short', function () {
    $short = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'Coral Key']]);
    $long = Island::factory()->create(['status' => 'live', 'title' => ['en' => 'A very long island name that goes on and on past the limit of a result']]);

    expect($this->get(route('islands.show', $short->slug))->getContent())->toMatch('/<title>Coral Key[^<]* · [^<]+<\/title>/');
    expect($this->get(route('islands.show', $long->slug))->getContent())->not->toMatch('/<title>[^<]* · [^<]+<\/title>/');
});

it('shows a broker\'s islands a page at a time', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    Island::factory()->count(26)->create(['status' => 'live', 'host_id' => $host->id]);

    $this->get(route('hosts.show', $host))->assertOk()->assertSee('?page=2', false);
});

it('tells crawlers not to follow the language switch links', function () {
    $this->get('/')->assertSee('rel="nofollow" hx-boost="false"', false);
});
