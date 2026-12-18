<?php

namespace App\Support;

use App\Models\Island;

/**
 * Everything the website, the API and the story page need to know about an island's immersive views.
 *
 * Interface: `for(island) -> array{modes, panoramas, video, model, story, any}` and `labels() -> mode => [name, explanation]`.
 * The modes are honest labels: a mode is listed only when the real material exists. "Illustrated 3D" is listed only when the owner marks it,
 * A 3D model counts as a "Real 3D scan" only when the owner has chosen that main view, meaning they say it was scanned on the island; any other model is shown as Illustrated 3D.
 * It is explained as artwork, never as a photo of the island.
 */
class Tour
{
    /** Hotspots per panorama. */
    public const MAX_HOTSPOTS = 10;

    /** Name and one-line explanation per mode. Both are translation keys: pass them through `__()` when showing. @return array<string, array{0: string, 1: string}> */
    public static function labels(bool $demo = false): array
    {
        $labels = [
            'panorama' => ['360 photo tour', 'Real 360 degree photos taken on the island. Drag or tilt your phone to look around.'],
            'video' => ['Drone video', 'Real moving pictures of the island, filmed by the owner.'],
            'scan' => ['Real 3D scan', 'A 3D model made from real photographs of the island. Turn it around, or place it in your room with AR.'],
            'illustrated' => ['Illustrated 3D', 'Artwork made for presentation only. It is not a photograph and not a survey of the island.'],
        ];

        // Demo listings use stand-in pictures: never tell visitors they were taken there.
        if ($demo) {
            $labels['panorama'][1] = 'Sample 360 photos to show how the viewer works. They were not taken on this island.';
        }

        return $labels;
    }

    /** @return array{modes: array<int, string>, panoramas: array<int, array<string, mixed>>, video: ?array{url: string, type: string, embed: ?string}, model: ?array{url: string, bytes: int}, story: bool, any: bool} */
    public function for(Island $island): array
    {
        $rows = $island->panoramas()->with('media')->get();
        $ids = $rows->pluck('id')->all();

        $panoramas = $rows->map(fn ($p) => [
            'id' => $p->id, 'label' => $p->label, 'preview' => $p->previewUrl(), 'url' => $p->tourUrl(),
            'yaw' => (float) $p->default_yaw, 'pitch' => (float) $p->default_pitch, 'hotspots' => $this->keepValid($p->hotspots, $ids),
        ])->filter(fn ($p) => $p['url'])->values()->all();

        $model = $island->getFirstMedia('model');
        $video = $this->video($island->video_url);

        $modes = array_values(array_filter([
            $panoramas ? 'panorama' : null,
            $video ? 'video' : null,
            $model && $island->tour_mode === 'scan' ? 'scan' : null,
            ($model && $island->tour_mode !== 'scan') || $island->tour_mode === 'illustrated' ? 'illustrated' : null,
        ]));

        return [
            'modes' => $modes,
            'panoramas' => $panoramas,
            'video' => $video,
            'model' => $model ? ['url' => $model->getUrl(), 'bytes' => (int) $model->size, 'labels' => array_values((array) $island->model_labels)] : null,
            'story' => $island->story_enabled && $island->status === 'live',
            'any' => $modes !== [],
        ];
    }

    /** @return array{url: string, type: string, embed: ?string}|null */
    private function video(?string $url): ?array
    {
        if (! $url) {
            return null;
        }

        if ($embed = VideoEmbed::embedUrl($url)) {
            return ['url' => $url, 'type' => 'embed', 'embed' => $embed];
        }

        $isFile = preg_match('#^https://[^\s]+\.(mp4|webm)(\?[^\s]*)?$#i', $url) === 1;

        return ['url' => $url, 'type' => $isFile ? 'file' : 'link', 'embed' => null];
    }

    /**
     * Keeps only arrows that lead to another panorama of the SAME island, with angles in range and a short label.
     *
     * @param  array<int, mixed>|null  $hotspots
     * @return array<int, array{target: int, yaw: float, pitch: float, label: string}>
     */
    public function cleanHotspots(?array $hotspots, Island $island): array
    {
        return $this->keepValid($hotspots, $island->panoramas()->pluck('id')->all());
    }

    /**
     * @param  array<int, mixed>|null  $hotspots
     * @param  array<int, int>  $ids  Panoramas of the island
     * @return array<int, array{target: int, yaw: float, pitch: float, label: string}>
     */
    private function keepValid(?array $hotspots, array $ids): array
    {
        $clean = [];

        foreach (array_slice((array) $hotspots, 0, self::MAX_HOTSPOTS) as $h) {
            $target = (int) ($h['target'] ?? 0);
            $yaw = $h['yaw'] ?? null;
            $pitch = $h['pitch'] ?? null;

            if (! in_array($target, $ids, true) || ! is_numeric($yaw) || ! is_numeric($pitch) || abs((float) $yaw) > 180 || abs((float) $pitch) > 90) {
                continue;
            }

            $clean[] = ['target' => $target, 'yaw' => round((float) $yaw, 2), 'pitch' => round((float) $pitch, 2), 'label' => mb_substr(trim(strip_tags((string) ($h['label'] ?? ''))), 0, 40)];
        }

        return $clean;
    }
}
