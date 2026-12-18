<?php

use App\Actions\Content\CreateCountryGuide;
use App\Models\Country;
use App\Models\Host;
use App\Models\Island;
use App\Settings\SiteSettings;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('shows the chat button only when a number is set', function () {
    $this->get('/')->assertDontSee('wa.me');

    $settings = app(SiteSettings::class);
    $settings->whatsapp = '+63 900 000 0000';
    $settings->save();

    $this->get('/?x=1')->assertSee('https://wa.me/639000000000', false);
});

it('lets the owner label spots on a 3D model and nobody else', function () {
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');
    $island = Island::factory()->create(['status' => 'live', 'host_id' => $host->id]);
    $island->addMedia(UploadedFile::fake()->createWithContent('m.glb', 'glTF'.str_repeat('0', 100)))->toMediaCollection('model');

    $this->actingAs($host->user)->post(route('host.tour.labels.store', $island), ['text' => 'Dock', 'position' => '0.5 0.1 -0.2'])->assertSessionHasNoErrors();
    $this->post(route('host.tour.labels.store', $island), ['text' => 'Bad', 'position' => 'here'])->assertSessionHasErrors('position');
    expect($island->fresh()->model_labels)->toHaveCount(1);
    $this->get(route('islands.show', $island->slug))->assertSee('Dock');

    $other = Host::factory()->create(['status' => 'approved']);
    $other->user->assignRole('host');
    $this->actingAs($other->user)->delete(route('host.tour.labels.destroy', [$island, 0]))->assertForbidden();
});

it('creates a country guide as an unpublished draft with nothing claimed', function () {
    $page = app(CreateCountryGuide::class)(Country::where('code', 'PH')->firstOrFail());

    expect($page->is_published)->toBeFalse()->and($page->kind)->toBe('guide')->and(json_encode($page->blocks))->toContain('To be written by a lawyer');
    $this->get(route('guides.show', $page->slug))->assertNotFound();
});
