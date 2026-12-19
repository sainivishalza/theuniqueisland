<?php

namespace App\Console\Commands;

use App\Actions\Islands\ImportPack;
use Illuminate\Console\Command;

/**
 * Imports a folder of islands YOU hold the rights to: `islands.csv`, plus optional photos, 360 photos and a 3D model per island.
 * Everything arrives as a DRAFT for review. Without --commit it only checks and reports.
 *
 * Folder layout (island folder name = the title as a web address, e.g. "Coral Key" -> coral-key):
 *   islands.csv   photos/coral-key/*.jpg   panoramas/coral-key/*.jpg   model/coral-key.glb
 */
class ImportIslandPack extends Command
{
    protected $signature = 'islands:import-pack {folder : Folder with islands.csv} {--host= : Host id to own the islands} {--commit : Really import (default: check only)}';

    protected $description = 'Import islands with their photos, 360 photos and 3D model from a folder (drafts)';

    public function handle(ImportPack $pack): int
    {
        $folder = rtrim((string) $this->argument('folder'), '/\\');
        $csv = $folder.DIRECTORY_SEPARATOR.'islands.csv';

        if (! is_file($csv)) {
            $this->error("No islands.csv in {$folder}.");

            return self::FAILURE;
        }

        $commit = (bool) $this->option('commit');
        $report = $pack->run($folder, $commit, $this->option('host') ? (int) $this->option('host') : null);
        $this->table(['Row', 'Title', 'Status', 'Message'], array_map(fn ($r) => [$r['row'], $r['title'], $r['status'], $r['message']], $report['rows']));

        if (! $commit) {
            $this->warn('Check only. Add --commit to import.');

            return $report['summary']['error'] ? self::FAILURE : self::SUCCESS;
        }

        array_map($this->line(...), $pack->lines);
        array_map($this->warn(...), $pack->warnings);
        $this->info("Imported {$report['summary']['created']} new and filled in {$report['summary']['updated']} draft(s). Review them in the admin, then approve.");

        return self::SUCCESS;
    }
}
