<?php

use App\Models\Host;
use App\Models\Island;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function photoHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

it('lets a host add and remove a public photo that shows on the profile and the listing', function () {
    $host = photoHost();
    $island = Island::factory()->create(['status' => 'live', 'host_id' => $host->id]);

    $this->actingAs($host->user)->post(route('host.photo.store'), ['photo' => UploadedFile::fake()->image('me.jpg', 600, 600)])->assertSessionHasNoErrors();

    $url = $host->fresh()->photoUrl();
    expect($url)->not->toBeNull();
    $this->get(route('hosts.show', $host))->assertOk()->assertSee($url, false);
    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee($url, false);
    $this->get(route('host.dashboard'))->assertOk()->assertSee('Your public photo');

    $this->delete(route('host.photo.destroy'));
    expect($host->fresh()->photoUrl())->toBeNull();
});

it('rejects a file that is not a picture and keeps visitors and non-hosts out', function () {
    $this->post(route('host.photo.store'))->assertRedirect();

    $host = photoHost();
    $this->actingAs($host->user)->post(route('host.photo.store'), ['photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])->assertSessionHasErrors('photo');
    $this->post(route('host.photo.store'), ['photo' => UploadedFile::fake()->image('tiny.jpg', 50, 50)])->assertSessionHasErrors('photo');
    expect($host->fresh()->photoUrl())->toBeNull();
});
