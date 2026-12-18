<?php

use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('never lets a host\'s text break out of the structured-data script tag', function () {
    $attack = 'Cay</script><script>alert(1)</script>';
    $island = Island::factory()->create(['status' => 'live', 'story_enabled' => true, 'title' => ['en' => $attack], 'description' => ['en' => $attack], 'tagline' => ['en' => $attack]]);

    foreach (['islands.show', 'islands.story'] as $route) {
        $html = $this->get(route($route, $island->slug))->assertOk()->getContent();

        expect($html)->not->toContain('<script>alert(1)</script>');
    }
});
