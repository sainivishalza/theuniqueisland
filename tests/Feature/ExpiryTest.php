<?php

use App\Actions\Islands\ChangeIslandStatus;
use App\Actions\Islands\IllegalStatusChange;
use App\Models\Island;
use App\Notifications\ListingExpired;
use App\Notifications\ListingExpiring;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('warns once before expiry, then takes the listing offline and tells the host', function () {
    Notification::fake();
    $soon = Island::factory()->create(['status' => 'live', 'expires_at' => now()->addDays(5)]);
    $far = Island::factory()->create(['status' => 'live', 'expires_at' => now()->addDays(200)]);
    $never = Island::factory()->create(['status' => 'live', 'expires_at' => null]);
    $past = Island::factory()->create(['status' => 'live', 'expires_at' => now()->subDay()]);

    $this->artisan('islands:expire')->assertSuccessful();
    $this->artisan('islands:expire')->assertSuccessful(); // second run sends nothing new

    expect($past->fresh()->status)->toBe('expired')->and($soon->fresh()->status)->toBe('live')->and($far->fresh()->status)->toBe('live')->and($never->fresh()->status)->toBe('live');
    Notification::assertSentToTimes($soon->host->user, ListingExpiring::class, 1);
    Notification::assertSentToTimes($past->host->user, ListingExpired::class, 1);
    Notification::assertNotSentTo($past->host->user, ListingExpiring::class);
    Notification::assertNotSentTo($far->host->user, ListingExpiring::class);
});

it('renews an expiring or expired listing and sets a new date, but not a draft', function () {
    $status = app(ChangeIslandStatus::class);
    $expired = Island::factory()->create(['status' => 'expired', 'expires_at' => now()->subDays(3)]);
    $soon = Island::factory()->create(['status' => 'live', 'expires_at' => now()->addDays(2), 'expiry_warned_at' => now()]);

    expect($status->canRenew($expired))->toBeTrue()->and($status->canRenew($soon))->toBeTrue();
    $status->host($expired, 'renew');
    $status->host($soon, 'renew');

    expect($expired->fresh()->status)->toBe('live')->and($expired->fresh()->expires_at->isFuture())->toBeTrue()
        ->and($soon->fresh()->expiry_warned_at)->toBeNull()->and(now()->diffInDays($soon->fresh()->expires_at))->toBeGreaterThan(300);

    $draft = Island::factory()->create(['status' => 'draft']);
    expect($status->canRenew($draft))->toBeFalse();
    expect(fn () => $status->host($draft, 'renew'))->toThrow(IllegalStatusChange::class);
});

it('gives a newly approved listing an expiry date', function () {
    $pending = Island::factory()->create(['status' => 'pending', 'expires_at' => null]);

    app(ChangeIslandStatus::class)->approve($pending);

    expect($pending->fresh()->expires_at->isFuture())->toBeTrue();
});
