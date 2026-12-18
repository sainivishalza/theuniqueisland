<?php

namespace App\Console\Commands;

use App\Actions\Tours\AddPanorama;
use App\Models\Island;
use App\Rules\EquirectangularImage;
use App\Rules\GlbFile;
use App\Support\IslandImporter;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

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

    public function handle(IslandImporter $importer, AddPanorama $addPanorama): int
    {
        $folder = rtrim((string) $this->argument('folder'), '/\\');
        $csv = $folder.DIRECTORY_SEPARATOR.'islands.csv';

        if (! is_file($csv)) {
            $this->error("No islands.csv in {$folder}.");

            return self::FAILURE;
        }

        $commit = (bool) $this->option('commit');
        $importer->requirePermission = true;
        $report = $importer->run($csv, ! $commit, $this->option('host') ? (int) $this->option('host') : null);
        $this->table(['Row', 'Title', 'Status', 'Message'], array_map(fn ($r) => [$r['row'], $r['title'], $r['status'], $r['message']], $report['rows']));

        if (! $commit) {
            $this->warn('Check only. Add --commit to import.');

            return $report['summary']['error'] ? self::FAILURE : self::SUCCESS;
        }

        foreach ($importer->createdIslands as $island) {
            $this->attach($island, $folder, $addPanorama);
        }

        $this->info("Imported {$report['summary']['created']} island(s) as drafts. Review them in the admin, then approve.");

        return self::SUCCESS;
    }

    private function attach(Island $island, string $folder, AddPanorama $addPanorama): void
    {
        $slug = Str::slug($island->getTranslation('title', 'en'));
        $photos = $this->files("{$folder}/photos/{$slug}", ['jpg', 'jpeg', 'png', 'webp']);
        $count = 0;

        foreach (array_slice($photos, 0, 30) as $path) {
            if (! $this->okImage($path, 10 * 1024 * 1024)) {
                $this->warn("  skipped photo {$path} (not a picture, or over 10 MB)");

                continue;
            }
            $island->addMedia($path)->preservingOriginal()->withCustomProperties(['alt' => $island->getTranslation('title', 'en')])->toMediaCollection('photos');
            $count++;
        }

        $tours = 0;
        foreach (array_slice($this->files("{$folder}/panoramas/{$slug}", ['jpg', 'jpeg', 'png', 'webp']), 0, 8) as $path) {
            $file = new UploadedFile($path, basename($path), null, null, true);
            $check = Validator::make(['i' => $file], ['i' => [new EquirectangularImage]]);

            if ($check->fails()) {
                $this->warn('  skipped 360 photo '.basename($path).': '.$check->errors()->first());

                continue;
            }
            $addPanorama($island, $file, Str::headline(pathinfo($path, PATHINFO_FILENAME)));
            $tours++;
        }

        $model = "{$folder}/model/{$slug}.glb";
        if (is_file($model)) {
            $file = new UploadedFile($model, basename($model), null, null, true);
            Validator::make(['m' => $file], ['m' => [new GlbFile]])->passes()
                ? $island->addMedia($model)->preservingOriginal()->toMediaCollection('model')
                : $this->warn("  skipped 3D model {$model} (not a valid .glb, or over 25 MB)");
        }

        $this->line("  {$island->getTranslation('title', 'en')}: {$count} photo(s), {$tours} 360 photo(s)");
    }

    /** @param array<int, string> $extensions @return array<int, string> */
    private function files(string $dir, array $extensions): array
    {
        $found = is_dir($dir) ? glob($dir.'/*.*') : [];
        $found = array_filter($found ?: [], fn ($f) => is_file($f) && in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), $extensions, true));
        sort($found);

        return array_values($found);
    }

    private function okImage(string $path, int $maxBytes): bool
    {
        return filesize($path) <= $maxBytes && @getimagesize($path) !== false;
    }
}
