<?php

use App\Models\Island;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('puts a heart on every card: a sign-in link for visitors, a live save for members', function () {
    $island = Island::factory()->create(['status' => 'live', 'listing_type' => 'sale', 'title' => ['en' => 'Heart Cay']]);
    $this->get('/buy')->assertOk()->assertSee('Save: Heart Cay')->assertSee(route('login'), false);

    $user = User::factory()->create();
    $this->actingAs($user)->get('/buy')->assertOk()->assertSee('on: false', false)->assertSee(route('favourites.toggle', $island->slug), false);
    $user->favourites()->attach($island->id);
    $this->actingAs($user)->get('/buy')->assertSee('on: true', false);
});

it('gives the island gallery a swipe strip class for phones', function () {
    $island = Island::factory()->create(['status' => 'live']);
    $this->get('/island/'.$island->slug)->assertOk()->assertSee('gallery-grid', false);
});
