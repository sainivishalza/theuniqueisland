<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A 64-bit "average hash" of a photo: shrink to 8 by 8 grey pixels and mark which are brighter than the average. Two copies of the
 * same photo, even resized or re-saved, differ in only a few bits. Used to find the same photo on two listings, and to search by photo.
 */
class PhotoFingerprint
{
    public static function ofFile(string $path): ?string
    {
        $data = @file_get_contents($path);
        $image = $data === false ? false : @imagecreatefromstring($data);
        if (! $image) {
            return null;
        }
        $small = imagecreatetruecolor(8, 8);
        imagecopyresampled($small, $image, 0, 0, 0, 0, 8, 8, imagesx($image), imagesy($image));
        $grey = [];
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $grey[] = (($rgb >> 16) & 255) * 0.299 + (($rgb >> 8) & 255) * 0.587 + ($rgb & 255) * 0.114;
            }
        }
        $avg = array_sum($grey) / 64;
        $bits = implode('', array_map(fn ($g) => $g > $avg ? '1' : '0', $grey));

        return str_pad(base_convert(substr($bits, 0, 32), 2, 16), 8, '0', STR_PAD_LEFT).str_pad(base_convert(substr($bits, 32), 2, 16), 8, '0', STR_PAD_LEFT);
    }

    public static function distance(string $a, string $b): int
    {
        $d = 0;
        foreach ([0, 8] as $at) {
            $d += substr_count(decbin(hexdec(substr($a, $at, 8)) ^ hexdec(substr($b, $at, 8))), '1');
        }

        return $d;
    }

    /** Fills in the fingerprint of live listings' photos that have none yet, a batch at a time. Returns how many were added. */
    public static function fillMissing(int $limit = 300): int
    {
        $done = 0;
        $media = Media::where('model_type', (new Island)->getMorphClass())->where('collection_name', 'photos')->whereNull('custom_properties->ahash')->limit($limit)->get();
        foreach ($media as $m) {
            $path = $m->hasGeneratedConversion('thumb') ? $m->getPath('thumb') : $m->getPath();
            $hash = self::ofFile($path);
            $m->setCustomProperty('ahash', $hash ?? 'none')->saveQuietly();
            $done += $hash ? 1 : 0;
        }

        return $done;
    }

    /** @return Collection<int, array{a: Media, b: Media, distance: int}> the same photo on listings of two different hosts */
    public static function duplicates(int $maxDistance = 4): Collection
    {
        $all = self::fingerprinted();
        $pairs = collect();
        $count = $all->count();
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                [$a, $b] = [$all[$i], $all[$j]];
                if ($a['island'] === $b['island'] || ($a['host'] && $a['host'] === $b['host'])) {
                    continue;
                }
                if (($d = self::distance($a['hash'], $b['hash'])) <= $maxDistance) {
                    $pairs->push(['a' => $a['media'], 'b' => $b['media'], 'distance' => $d]);
                }
            }
        }

        return $pairs->sortBy('distance')->take(100)->values();
    }

    /** @return Collection<int, int> island ids whose photos look most like the given fingerprint, closest first */
    public static function similarIslands(string $hash, int $maxDistance = 14, int $limit = 12): Collection
    {
        return self::fingerprinted()->map(fn ($row) => ['island' => $row['island'], 'd' => self::distance($hash, $row['hash'])])
            ->filter(fn ($row) => $row['d'] <= $maxDistance)->sortBy('d')->unique('island')->take($limit)->pluck('island')->values();
    }

    /** @return Collection<int, array{media: Media, hash: string, island: int, host: ?int}> */
    private static function fingerprinted(): Collection
    {
        $live = Island::live()->pluck('host_id', 'id');

        return Media::where('model_type', (new Island)->getMorphClass())->where('collection_name', 'photos')->whereIn('model_id', $live->keys())->whereNotNull('custom_properties->ahash')->limit(5000)->get()
            ->filter(fn (Media $m) => preg_match('/^[0-9a-f]{16}$/', (string) $m->getCustomProperty('ahash')))
            ->map(fn (Media $m) => ['media' => $m, 'hash' => (string) $m->getCustomProperty('ahash'), 'island' => (int) $m->model_id, 'host' => $live[$m->model_id] ?? null])->values();
    }
}
