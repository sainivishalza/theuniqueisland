<?php

namespace App\Console\Commands;

use App\Settings\SiteSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Opens the newest backup file the way a restore would: unlocks it with the archive password, reads the database dump and checks that it holds every table
 * and some rows of the important ones. Nothing is restored or changed. The result is emailed.
 */
class VerifyBackup extends Command
{
    protected $signature = 'backup:verify';

    protected $description = 'Check that the newest backup can be opened and contains the data';

    public function handle(SiteSettings $site): int
    {
        [$ok, $lines] = $this->check();
        $this->line(implode("\n", $lines));
        if ($site->contact_email) {
            Mail::raw(($ok ? 'The newest backup can be opened and holds your data.' : 'PROBLEM: the newest backup did not pass the check.')."\n\n".implode("\n", $lines), fn ($m) => $m->to($site->contact_email)->subject('Backup check: '.($ok ? 'ok' : 'PROBLEM')));
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{0: bool, 1: array<int, string>} */
    public function check(): array
    {
        $zips = collect(glob(storage_path('app').'/*/*.zip') ?: [])->merge(glob(storage_path('app').'/*/*/*.zip') ?: [])->sortByDesc(fn ($f) => filemtime($f))->values();
        if ($zips->isEmpty()) {
            return [false, ['No backup file found on this server.']];
        }
        $file = $zips->first();
        $lines = ['File: '.basename($file).' ('.round(filesize($file) / 1048576, 1).' MB, made '.date('j M Y H:i', filemtime($file)).' UTC)'];
        if (time() - filemtime($file) > 2 * 86400) {
            $lines[] = 'The newest backup is older than two days.';

            return [false, $lines];
        }
        $zip = new \ZipArchive;
        if ($zip->open($file) !== true) {
            return [false, [...$lines, 'The file could not be opened.']];
        }
        if ($password = config('backup.backup.password')) {
            $zip->setPassword($password);
        }
        $dump = null;
        $files = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with($name, '.sql') || str_ends_with($name, '.sql.gz')) {
                $dump = $name;
            } elseif (! str_ends_with($name, '/')) {
                $files++;
            }
        }
        if (! $dump) {
            return [false, [...$lines, 'No database dump inside.']];
        }
        $stream = $zip->getStream($dump);
        if (! $stream) {
            return [false, [...$lines, 'The database dump could not be unlocked: is the archive password right?']];
        }
        $tables = [];
        $rows = [];
        while (($line = fgets($stream)) !== false) {
            if (preg_match('/^CREATE TABLE `?([\w]+)`?/', $line, $m)) {
                $tables[$m[1]] = true;
            } elseif (preg_match('/^INSERT INTO `?([\w]+)`?/', $line, $m)) {
                $rows[$m[1]] = ($rows[$m[1]] ?? 0) + 1;
            }
        }
        fclose($stream);
        $zip->close();

        $live = collect(Schema::getTableListing())->map(fn ($t) => str($t)->afterLast('.')->toString());
        $missing = $live->reject(fn ($t) => isset($tables[$t]))->values();
        $lines[] = 'Database dump: '.count($tables).' tables, '.$live->count().' tables on the live site.';
        $lines[] = 'Files in the archive: '.$files;
        foreach (['islands', 'users', 'hosts', 'enquiries', 'media'] as $table) {
            $lines[] = "- {$table}: ".(($rows[$table] ?? 0) > 0 ? 'has rows' : 'no rows');
        }
        if ($missing->isNotEmpty()) {
            $lines[] = 'Missing from the dump: '.$missing->take(10)->implode(', ');
        }

        return [$missing->isEmpty() && ($rows['islands'] ?? 0) > 0 && ($rows['users'] ?? 0) > 0, $lines];
    }
}
