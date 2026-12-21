<?php

use App\Actions\Mail\BrokerMail;
use App\Console\Commands\VerifyBackup;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('reports a problem when there is no usable backup', function () {
    [$ok, $lines] = app(VerifyBackup::class)->check();
    expect($ok)->toBeFalse()->and($lines[0])->toContain('backup');
});

it('shows the guide to staff only, and finds enquiries by phone and island name', function () {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->actingAs(User::factory()->create())->get('/admin/run-the-site')->assertForbidden();

    $island = Island::factory()->create(['title' => ['en' => 'Pearl Cay']]);
    Enquiry::factory()->create(['island_id' => $island->id, 'phone' => '+639171234567', 'name' => 'Ana']);
    $this->actingAs($admin)->get('/admin/run-the-site')->assertOk()->assertSee('Every day');
    expect(EnquiryResource::getGlobalSearchResults('639171234567'))->toHaveCount(1)
        ->and(EnquiryResource::getGlobalSearchResults('Pearl'))->toHaveCount(1);
});

it('shows a broker four steps and ticks the finished ones', function () {
    $broker = Host::factory()->create(['permission_status' => 'agreed']);
    $this->get(BrokerMail::class ? app(BrokerMail::class)->link($broker) : '/')->assertOk()->assertSee('Accept the commission agreement')->assertSee('✓');
});
