<?php

namespace App\Actions\Islands;

use App\Actions\Tours\AddPanorama;
use App\Jobs\AttachPackPhotosJob;
use App\Models\Island;
use App\Rules\EquirectangularImage;
use App\Rules\GlbFile;
use App\Support\IslandImporter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * A pack of islands someone has the right to publish: `islands.csv` plus photos, 360 photos and a 3D model per island.
 * Every row must say where its material came from and when permission was given, and everything arrives as a DRAFT.
 */
class ImportPack
{
    /** More than this in one file would outlast the server's time limit. */
    public const MAX_ISLANDS = 350;

    public const MAX_PHOTOS = 1500;

    private const MAX_UNPACKED = 900 * 1024 * 1024;

    /** Only these paths are ever taken out of a ZIP file, with or without one folder around them. */
    private const WANTED = '#^(?:[^/\\\\]+/)?((?:islands\.csv)|(?:photos/(?:[a-z0-9-]+/)?[^/\\\\]+\.(?:jpe?g|png|webp|avif))|(?:panoramas/[a-z0-9-]+/[^/\\\\]+\.(?:jpe?g|png|webp))|(?:model/[a-z0-9-]+\.glb))$#i';

    /** @var array<int, string> */
    public array $warnings = [];

    /** @var array<int, string> */
    public array $lines = [];

    public function __construct(private IslandImporter $importer, private AddPanorama $addPanorama) {}

    /** @return array{summary: array<string, int>, rows: array<int, array{row: int, title: string, status: string, message: string}>} */
    public function run(string $folder, bool $commit, ?int $hostId = null, ?string $agreedOn = null, bool $photosLater = false): array
    {
        $this->importer->requirePermission = true;
        $this->importer->defaults = $agreedOn ? ['asset_source' => 'broker_feed', 'permission_date' => substr($agreedOn, 0, 10)] : [];
        $report = $this->importer->run($folder.DIRECTORY_SEPARATOR.'islands.csv', ! $commit, $hostId);

        foreach ($commit ? $this->importer->createdIslands : [] as $row => $island) {
            $named = $this->importer->photoNames[$row] ?? [];
            $photosLater ? AttachPackPhotosJob::dispatch($island->id, $folder, $named) : $this->attach($island, $folder, $named);
        }

        return $report;
    }

    /**
     * Takes the wanted files out of a ZIP into an empty folder. Anything else in it, including paths that climb upwards, is left inside.
     * With a CSV uploaded beside the ZIP, pictures anywhere in the ZIP are taken and sit together in photos/.
     */
    public function unzip(string $zipPath, string $into, ?string $csvPath = null): void
    {
        $zip = $this->open($zipPath);
        $wanted = $this->entries($zip, $csvPath !== null);

        foreach ($wanted as $name => $path) {
            $target = $into.DIRECTORY_SEPARATOR.strtolower(dirname($path)).DIRECTORY_SEPARATOR.basename($path);
            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0700, true);
            }
            copy('zip://'.$zipPath.'#'.$name, $target);
        }
        $zip->close();

        if (! is_dir($into)) {
            mkdir($into, 0700, true);
        }
        $csv = $into.DIRECTORY_SEPARATOR.'islands.csv';
        if ($csvPath !== null) {
            copy($csvPath, $csv);
        }
        $this->checkCsv($csv);
    }

    /** @return array<int, string> The file names of the pictures in a ZIP, without unpacking it. */
    public function pictureNames(string $zipPath, bool $loose = true): array
    {
        $zip = $this->open($zipPath);
        $names = array_map('basename', array_filter($this->entries($zip, $loose), fn ($path) => str_starts_with($path, 'photos/')));
        $zip->close();

        return array_values($names);
    }

    public function checkCsv(string $csv): void
    {
        if (! is_file($csv)) {
            throw new RuntimeException('There is no islands.csv. Upload the CSV file beside the ZIP, or put islands.csv inside it.');
        }
        if (count(array_filter(array_map('trim', file($csv)))) - 1 > self::MAX_ISLANDS) {
            throw new RuntimeException('Put at most '.self::MAX_ISLANDS.' islands in one upload.');
        }
    }

    private function open(string $zipPath): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('That file is not a ZIP file that can be opened.');
        }

        return $zip;
    }

    /** @return array<string, string> ZIP entry name => where it goes inside the folder */
    private function entries(ZipArchive $zip, bool $loose): array
    {
        $found = [];
        $total = $pictures = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_contains($name, '..') || str_contains($name, '__MACOSX')) {
                continue;
            }
            if (preg_match(self::WANTED, $name, $m)) {
                $path = $m[1];
            } elseif ($loose && preg_match('#(?:^|/)([^/\\\\]+\.(?:jpe?g|png|webp|avif))$#i', $name, $m)) {
                $path = 'photos/'.$m[1];
            } else {
                continue;
            }

            $total += (int) ($zip->statIndex($i)['size'] ?? 0);
            $pictures += str_starts_with($path, 'photos/') ? 1 : 0;
            if ($total > self::MAX_UNPACKED) {
                throw new RuntimeException('The pack is too large. Split it into smaller ZIP files.');
            }
            if ($pictures > self::MAX_PHOTOS) {
                throw new RuntimeException('Put at most '.self::MAX_PHOTOS.' photos in one upload.');
            }
            $found[$name] = $path;
        }

        return $found;
    }

    /** @param array<int, string> $named Pictures listed in the row; they sit together in photos/. */
    public function attach(Island $island, string $folder, array $named = []): void
    {
        $slug = Str::slug($island->getTranslation('title', 'en'));
        $photos = $named
            ? array_values(array_filter(array_map(fn ($name) => "{$folder}/photos/{$name}", $named), 'is_file'))
            : $this->files("{$folder}/photos/{$slug}", ['jpg', 'jpeg', 'png', 'webp']);
        if ($missing = count($named) - ($named ? count($photos) : 0)) {
            $this->warnings[] = "{$island->getTranslation('title', 'en')}: {$missing} picture(s) named in the CSV were not in photos/.";
        }
        $count = 0;

        foreach (array_slice($photos, 0, 30) as $path) {
            if (! $this->okImage($path, 10 * 1024 * 1024)) {
                $this->warnings[] = ("  skipped photo {$path} (not a picture, or over 10 MB)");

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
                $this->warnings[] = ('  skipped 360 photo '.basename($path).': '.$check->errors()->first());

                continue;
            }
            ($this->addPanorama)($island, $file, Str::headline(pathinfo($path, PATHINFO_FILENAME)));
            $tours++;
        }

        $model = "{$folder}/model/{$slug}.glb";
        if (is_file($model)) {
            $file = new UploadedFile($model, basename($model), null, null, true);
            Validator::make(['m' => $file], ['m' => [new GlbFile]])->passes()
                ? $island->addMedia($model)->preservingOriginal()->toMediaCollection('model')
                : $this->warnings[] = ("  skipped 3D model {$model} (not a valid .glb, or over 25 MB)");
        }

        $this->lines[] = "{$island->getTranslation('title', 'en')}: {$count} photo(s), {$tours} 360 photo(s)";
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
