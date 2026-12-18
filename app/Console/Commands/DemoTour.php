<?php

namespace App\Console\Commands;

use App\Models\Island;
use Illuminate\Console\Command;

/**
 * Gives a DEMO island three generated 360 scenes with arrows between them, so the tour screens can be tried without real photos.
 * The pictures are drawn artwork, labelled "Demo scene". Refuses to run in production; `demo:purge` removes the island.
 */
class DemoTour extends Command
{
    protected $signature = 'tours:demo {slug? : Island slug (default: first live demo island)}';

    protected $description = 'Attach three generated demo 360 scenes to a demo island (local use only)';

    /** @var array<int, array{0: string, 1: array<int, int>, 2: array<int, int>, 3: array<int, int>}> label, sky top, sky bottom, sea */
    private const SCENES = [
        ['Demo scene: the dock', [20, 90, 150], [250, 200, 150], [15, 120, 140]],
        ['Demo scene: the beach', [40, 130, 200], [255, 235, 200], [30, 160, 170]],
        ['Demo scene: the view', [15, 40, 90], [240, 140, 110], [20, 60, 90]],
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Demo scenes are for local use only.');

            return self::FAILURE;
        }

        $island = $this->argument('slug')
            ? Island::where('slug', $this->argument('slug'))->first()
            : Island::where('is_demo', true)->where('status', 'live')->first();

        if (! $island) {
            $this->error('No island found. Pass a slug, or seed demo islands first.');

            return self::FAILURE;
        }

        $island->panoramas()->get()->each->delete();
        $made = [];

        foreach (self::SCENES as $i => [$label, $skyTop, $skyBottom, $sea]) {
            $panorama = $island->panoramas()->create(['label' => $label, 'sort' => $i + 1, 'default_yaw' => 0, 'default_pitch' => 0]);
            $file = $this->draw($label, $skyTop, $skyBottom, $sea, $i);
            $panorama->addMedia($file)->toMediaCollection('panorama');
            $made[] = $panorama;
        }

        foreach ($made as $i => $panorama) {
            $next = $made[($i + 1) % count($made)];
            $previous = $made[($i + count($made) - 1) % count($made)];
            $panorama->update(['hotspots' => [
                ['target' => $next->id, 'yaw' => 60, 'pitch' => -8, 'label' => 'Next: '.str_replace('Demo scene: ', '', $next->label)],
                ['target' => $previous->id, 'yaw' => -60, 'pitch' => -8, 'label' => 'Back: '.str_replace('Demo scene: ', '', $previous->label)],
            ]]);
        }

        $island->update(['tour_mode' => 'illustrated', 'story_enabled' => true]);
        $this->info("Added 3 demo scenes to {$island->slug}.");

        return self::SUCCESS;
    }

    /** Draws one 4096 x 2048 scene: sky gradient, sea, sun, island and a tick mark every 30 degrees so arrow angles are easy to check. */
    private function draw(string $label, array $top, array $bottom, array $sea, int $seed): string
    {
        [$w, $h] = [4096, 2048];
        $img = imagecreatetruecolor($w, $h);
        $horizon = (int) ($h * 0.52);

        for ($y = 0; $y < $h; $y++) {
            if ($y < $horizon) {
                $t = $y / $horizon;
                $c = array_map(fn ($a, $b) => (int) ($a + ($b - $a) * $t), $top, $bottom);
            } else {
                $t = ($y - $horizon) / ($h - $horizon);
                $c = array_map(fn ($a) => (int) max(0, $a * (1 - 0.55 * $t)), $sea);
            }
            imageline($img, 0, $y, $w, $y, imagecolorallocate($img, ...$c));
        }

        $sun = imagecolorallocate($img, 255, 244, 210);
        imagefilledellipse($img, (int) ($w * (0.25 + 0.2 * $seed)), $horizon - 160, 220, 220, $sun);

        $sand = imagecolorallocate($img, 232, 214, 170);
        $green = imagecolorallocate($img, 30, 110, 70);
        foreach ([0.1, 0.5, 0.85] as $k => $x) {
            $cx = (int) ($w * (($x + 0.07 * $seed) - floor($x + 0.07 * $seed)));
            imagefilledellipse($img, $cx, $horizon + 30, 700, 120, $sand);
            imagefilledellipse($img, $cx, $horizon - 20, 360, 150, $green);
        }

        $line = imagecolorallocate($img, 255, 255, 255);
        for ($deg = -180; $deg < 180; $deg += 30) {
            $x = (int) (($deg + 180) / 360 * $w);
            imageline($img, $x, $horizon - 40, $x, $horizon + 40, $line);
            imagestring($img, 5, $x + 6, $horizon + 44, (string) $deg, $line);
        }
        imagestring($img, 5, 20, 20, $label.' - generated artwork, not a photo', $line);

        $path = tempnam(sys_get_temp_dir(), 'pano').'.jpg';
        imagejpeg($img, $path, 82);

        return $path;
    }
}
