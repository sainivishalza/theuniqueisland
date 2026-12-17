<?php

use App\Support\HealthCheck;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function putBackup(string $disk = 'local'): void
{
    Storage::fake($disk);
    Storage::disk($disk)->put(config('backup.backup.name').'/'.now()->format('Y-m-d-H-i-s').'.zip', 'zip'); // Spatie reads the date from the file name
}

it('keeps backups on the server only until the off-server copy is switched on in .env', function () {
    expect(config('backup.backup.destination.disks'))->toBe(['local'])->and(config('backup.monitor_backups.0.disks'))->toBe(['local'])
        ->and(config('backup.backup.destination.continue_on_failure'))->toBeTrue();

    // The offsite disk exists and fails loudly (an upload error must be an error, not a silent success).
    expect(config('filesystems.disks.offsite.driver'))->toBe('s3')->and(config('filesystems.disks.offsite.throw'))->toBeTrue();
});

it('adds the offsite disk to both the backup run and the backup monitor when BACKUP_OFFSITE is true', function () {
    Env::getRepository()->set('BACKUP_OFFSITE', 'true');
    try {
        $config = require config_path('backup.php');
    } finally {
        Env::getRepository()->clear('BACKUP_OFFSITE');
    }

    expect($config['backup']['destination']['disks'])->toBe(['local', 'offsite'])->and($config['monitor_backups'][0]['disks'])->toBe(['local', 'offsite']);
});

it('reports a fresh backup as healthy', function () {
    putBackup();

    $r = $this->getJson('/health')->assertOk()->assertJsonPath('checks.backup.ok', true);

    expect($r->json('checks.backup.detail'))->toContain('local:');
});

it('goes red when the newest backup is older than a day and a half', function () {
    putBackup();
    $this->travel(40)->hours();
    Cache::put(HealthCheck::HEARTBEAT_KEY, now()->timestamp); // keep the cron check green so only the backup is under test

    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.backup.ok', false)->assertJsonPath('checks.scheduler.ok', true);
    expect($this->getJson('/health')->json('checks.backup.detail'))->toContain('local: newest is 40h old');
});

it('accepts a missing backup on a developer machine but not in production', function () {
    Storage::fake('local');

    $this->getJson('/health')->assertOk()->assertJsonPath('checks.backup.detail', 'local: none yet');

    app()->detectEnvironment(fn () => 'production');
    Cache::put(HealthCheck::HEARTBEAT_KEY, now()->timestamp);
    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.backup.ok', false)->assertJsonPath('checks.backup.detail', fn ($d) => str_contains($d, 'local: no backup found'));
});

it('checks every destination, so a stale off-server copy turns the health check red', function () {
    config(['backup.backup.destination.disks' => ['local', 'offsite']]);
    putBackup('local');
    Storage::fake('offsite');
    app()->detectEnvironment(fn () => 'production');
    Cache::put(HealthCheck::HEARTBEAT_KEY, now()->timestamp);

    $this->getJson('/health')->assertStatus(503)->assertJsonPath('checks.backup.detail', fn ($d) => str_contains($d, 'offsite: no backup found') && ! str_contains($d, 'local:'));

    Storage::disk('offsite')->put(config('backup.backup.name').'/'.now()->format('Y-m-d-H-i-s').'.zip', 'zip');
    $this->getJson('/health')->assertOk()->assertJsonPath('checks.backup.ok', true);
});

it('makes the launch check fail until backups leave the server and are encrypted', function () {
    Artisan::call('app:preflight');
    $before = Artisan::output();
    expect($before)->toContain('[FAIL] Backups are copied off the server')->toContain('[FAIL] Backup archives are encrypted');

    config([
        'backup.backup.destination.disks' => ['local', 'offsite'],
        'filesystems.disks.offsite.bucket' => 'island-backups', 'filesystems.disks.offsite.key' => 'k',
        'backup.backup.password' => 'a-long-random-password',
    ]);
    Artisan::call('app:preflight');
    $after = Artisan::output();

    expect($after)->toContain('[ok]   Backups are copied off the server')->toContain('[ok]   Backup archives are encrypted');
});
