<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;

/**
 * The site's vital signs, for uptime monitors and for you.
 *
 * Interface: `run() -> ['ok' => bool, 'checks' => [name => ['ok' => bool, 'detail' => string]]]`.
 * `ok` is false when something that would hurt users is broken, and the /health route then answers 503 so a monitor can alert.
 * The scheduler heartbeat matters most on shared hosting: if the cron job stops, no emails are sent and no backups run, and nothing else would notice.
 * Details are short and contain no secrets (no hostnames, paths or credentials).
 */
class HealthCheck
{
    public const HEARTBEAT_KEY = 'heartbeat.scheduler';

    /** The scheduler runs every minute; allow for a few missed runs before calling it dead. */
    public const HEARTBEAT_MAX_AGE_SECONDS = 600;

    /** Queued jobs waiting longer than this mean the queue is not being processed. */
    public const QUEUE_MAX_AGE_SECONDS = 900;

    /** Backups run daily at 01:30; a newest copy older than this means they stopped. */
    public const BACKUP_MAX_AGE_HOURS = 36;

    /** @return array{ok: bool, checks: array<string, array{ok: bool, detail: string}>} */
    public function run(): array
    {
        $checks = [
            'database' => $this->guard(fn () => DB::select('select 1') ? [true, 'reachable'] : [false, 'no answer']),
            'php' => $this->guard(fn () => [true, 'PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION]),
            'cache' => $this->guard(function () {
                Cache::put('health.probe', 'ok', 10);

                return [Cache::get('health.probe') === 'ok', 'read and write'];
            }),
            'storage' => $this->guard(function () {
                $name = 'health-'.bin2hex(random_bytes(4)).'.tmp';
                Storage::disk('local')->put($name, 'ok');
                $ok = Storage::disk('local')->get($name) === 'ok';
                Storage::disk('local')->delete($name);

                return [$ok, 'writable'];
            }),
            'scheduler' => $this->guard(fn () => $this->scheduler()),
            'queue' => $this->guard(fn () => $this->queue()),
            'backup' => $this->guard(fn () => $this->backup()),
        ];

        return ['ok' => ! in_array(false, array_column($checks, 'ok'), true), 'checks' => $checks];
    }

    /** @return array{0: bool, 1: string} */
    private function scheduler(): array
    {
        $last = Cache::get(self::HEARTBEAT_KEY);

        if ($last === null) {
            // Never ran. Fine on a developer machine, a failure in production (cron was never set up, or just stopped).
            return [! app()->isProduction(), 'no heartbeat recorded yet'];
        }

        $age = now()->timestamp - (int) $last;

        return [$age <= self::HEARTBEAT_MAX_AGE_SECONDS, $age <= self::HEARTBEAT_MAX_AGE_SECONDS ? "ran {$age}s ago" : "last ran {$age}s ago: is the cron job running?"];
    }

    /**
     * The newest backup on every configured destination (the server and, when enabled, the off-server copy) must be recent.
     * Locally a missing backup is fine; in production it is a failure (run `php artisan backup:run` once after deploying).
     *
     * @return array{0: bool, 1: string}
     */
    private function backup(): array
    {
        $problems = [];
        $notes = [];

        foreach ((array) config('backup.backup.destination.disks') as $disk) {
            $newest = BackupDestination::create($disk, config('backup.backup.name'))->newestBackup();

            if ($newest === null) {
                if (app()->isProduction()) {
                    $problems[] = "{$disk}: no backup found";
                } else {
                    $notes[] = "{$disk}: none yet";
                }

                continue;
            }

            $hours = (int) $newest->date()->diffInHours(now(), true);
            $hours > self::BACKUP_MAX_AGE_HOURS ? $problems[] = "{$disk}: newest is {$hours}h old" : $notes[] = "{$disk}: {$hours}h old";
        }

        return $problems === [] ? [true, implode('; ', $notes) ?: 'no destination configured'] : [false, implode('; ', $problems).': is the cron job running?'];
    }

    /** @return array{0: bool, 1: string} */
    private function queue(): array
    {
        if (config('queue.default') === 'sync') {
            return [true, 'sync (no queue)'];
        }

        $stuck = DB::table('jobs')->where('created_at', '<=', now()->subSeconds(self::QUEUE_MAX_AGE_SECONDS)->timestamp)->count();
        $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

        return [$stuck === 0, $stuck === 0 ? "processing; {$failed} failed in 24h" : "{$stuck} job(s) waiting too long: is the queue worker running?"];
    }

    /**
     * @param  callable(): array{0: bool, 1: string}  $check
     * @return array{ok: bool, detail: string}
     */
    private function guard(callable $check): array
    {
        try {
            [$ok, $detail] = $check();

            return ['ok' => $ok, 'detail' => $detail];
        } catch (Throwable) {
            return ['ok' => false, 'detail' => 'error while checking'];
        }
    }
}
