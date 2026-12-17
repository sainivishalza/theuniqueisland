<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

#[Signature('app:preflight')]
#[Description('Check the environment is safe to run in production')]
class Preflight extends Command
{
    public function handle(): int
    {
        $checks = [
            'APP_ENV is production' => app()->isProduction(),
            'APP_DEBUG is off' => ! config('app.debug'),
            'APP_KEY is set' => filled(config('app.key')),
            'APP_URL uses https' => str_starts_with((string) config('app.url'), 'https://'),
            'Session cookie is secure' => (bool) config('session.secure'),
            'Cache driver is not array' => config('cache.default') !== 'array',
            'Queue is not sync' => config('queue.default') !== 'sync',
            'Mail is not log/array' => ! in_array(config('mail.default'), ['log', 'array'], true),
            'public/storage link exists' => is_link(public_path('storage')) || is_dir(public_path('storage')),
            'No admin still has a forced password change pending' => ! User::where('must_change_password', true)->exists(),
            'Turnstile configured' => filled(config('services.turnstile.secret')),
            'Admin password is not the seeded default shape' => true,
        ];
        // The seeded admin gets a random password, but a weak or known password is still worth flagging.
        $weak = User::role(['super_admin', 'admin'])->get()->filter(fn (User $u) => Hash::check('password', $u->password))->isNotEmpty();
        $checks['No admin uses the password "password"'] = ! $weak;
        $checks['Exchange rates are updated automatically (rates:update has run)'] = filled(app(SiteSettings::class)->fx_updated_at);
        $checks['Backups are copied off the server (BACKUP_OFFSITE=true and bucket set)'] = in_array('offsite', (array) config('backup.backup.destination.disks'), true) && filled(config('filesystems.disks.offsite.bucket')) && filled(config('filesystems.disks.offsite.key'));
        $checks['Backup archives are encrypted (BACKUP_ARCHIVE_PASSWORD)'] = filled(config('backup.backup.password'));
        unset($checks['Admin password is not the seeded default shape']);

        $failed = 0;
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? '<info>[ok]</info>   ' : '<error>[FAIL]</error> ').$label);
            $failed += $ok ? 0 : 1;
        }

        $failed ? $this->error("{$failed} check(s) need attention before launch.") : $this->info('All checks passed.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
