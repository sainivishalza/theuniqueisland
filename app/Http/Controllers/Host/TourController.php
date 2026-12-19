<?php

namespace App\Http\Controllers\Host;

use App\Actions\Tours\AddPanorama;
use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Models\IslandPanorama;
use App\Rules\EquirectangularImage;
use App\Rules\GlbFile;
use App\Support\StoryScenes;
use App\Support\Tour;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** The host's "3D / Tour" page: 360 photos with arrows, video link, 3D scan and the story switch. Only the island's owner (or an admin) gets in. */
class TourController extends Controller
{
    public function index(Island $island, Tour $tour)
    {
        $this->authorize('update', $island);

        return view('host.tour', ['island' => $island, 'panoramas' => $island->panoramas()->with('media')->get(), 'tour' => $tour->for($island), 'labels' => Tour::labels(), 'scenes' => StoryScenes::normalize($island->story_scenes)]);
    }

    public function settings(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $data = $request->validate([
            'video_url' => ['nullable', 'url:https', 'max:500'],
            'tour_mode' => ['required', Rule::in(['none', 'panorama', 'video', 'scan', 'illustrated'])],
            'story_enabled' => ['sometimes', 'boolean'],
        ]);
        $island->update(['video_url' => $data['video_url'] ?? null, 'tour_mode' => $data['tour_mode'], 'story_enabled' => $request->boolean('story_enabled')]);

        return back()->with('status', 'Tour settings saved.');
    }

    public function scenes(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $data = $request->validate(['scenes' => ['required', 'array'], 'scenes.*.order' => ['nullable', 'integer', 'between:1,20'], 'scenes.*.caption' => ['nullable', 'string', 'max:60']]);

        $rows = collect(StoryScenes::KEYS)->map(fn (string $key) => [
            'key' => $key, 'enabled' => $request->boolean("scenes.{$key}.enabled"), 'caption' => (string) ($data['scenes'][$key]['caption'] ?? ''), 'order' => (int) ($data['scenes'][$key]['order'] ?? 99),
        ])->sortBy('order')->values()->map(fn (array $r) => Arr::except($r, 'order'))->all();

        $island->update(['story_scenes' => StoryScenes::normalize($rows)]);

        return back()->with('status', 'Story scenes saved.');
    }

    public function storeUpdate(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $data = $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'], 'note' => ['required', 'string', 'max:300']]);
        abort_if($island->getMedia('journal')->count() >= 30, 422, 'Remove an old update first.');
        $island->addMediaFromRequest('photo')->withCustomProperties(['note' => strip_tags($data['note'])])->toMediaCollection('journal');

        return back()->with('status', 'Update added.');
    }

    public function destroyUpdate(Island $island, int $media)
    {
        $this->authorize('update', $island);
        $island->getMedia('journal')->firstWhere('id', $media)?->delete();

        return back()->with('status', 'Update removed.');
    }

    public function storeLabel(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $data = $request->validate(['text' => ['required', 'string', 'max:40'], 'position' => ['required', 'regex:/^-?\d+(\.\d+)?( -?\d+(\.\d+)?){2}$/']]);
        abort_if(count((array) $island->model_labels) >= 10, 422, 'A model can have up to 10 labels.');
        $island->update(['model_labels' => [...(array) $island->model_labels, ['text' => strip_tags($data['text']), 'position' => $data['position']]]]);

        return back()->with('status', 'Label added.');
    }

    public function destroyLabel(Island $island, int $index)
    {
        $this->authorize('update', $island);
        $labels = array_values((array) $island->model_labels);
        unset($labels[$index]);
        $island->update(['model_labels' => array_values($labels)]);

        return back()->with('status', 'Label removed.');
    }

    public function storePanorama(Request $request, Island $island, AddPanorama $add)
    {
        $this->authorize('update', $island);
        $data = $request->validate(['label' => ['required', 'string', 'max:60'], 'image' => ['required', 'file', 'max:'.(12 * 1024), new EquirectangularImage]]);
        $add($island, $request->file('image'), $data['label']);

        return back()->with('status', '360 photo added.');
    }

    public function updatePanorama(Request $request, Island $island, IslandPanorama $panorama, Tour $tour)
    {
        $this->authorize('update', $island);
        abort_unless($panorama->island_id === $island->id, 404);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'], 'default_yaw' => ['nullable', 'numeric', 'between:-180,180'], 'default_pitch' => ['nullable', 'numeric', 'between:-90,90'],
            'hotspots' => ['nullable', 'array', 'max:'.Tour::MAX_HOTSPOTS], 'hotspots.*.target' => ['nullable', 'integer'], 'hotspots.*.yaw' => ['nullable', 'numeric'], 'hotspots.*.pitch' => ['nullable', 'numeric'], 'hotspots.*.label' => ['nullable', 'string', 'max:40'],
        ]);
        $hotspots = array_values(array_filter($tour->cleanHotspots($data['hotspots'] ?? [], $island), fn ($h) => $h['target'] !== $panorama->id));
        $panorama->update(['label' => $data['label'], 'default_yaw' => $data['default_yaw'] ?? 0, 'default_pitch' => $data['default_pitch'] ?? 0, 'hotspots' => $hotspots]);

        return back()->with('status', 'Photo saved.');
    }

    public function destroyPanorama(Island $island, IslandPanorama $panorama)
    {
        $this->authorize('update', $island);
        abort_unless($panorama->island_id === $island->id, 404);
        $panorama->delete();

        return back()->with('status', '360 photo removed.');
    }

    public function storeModel(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $request->validate(['model' => ['required', 'file', new GlbFile]]);
        $island->addMediaFromRequest('model')->toMediaCollection('model');

        return back()->with('status', '3D scan uploaded.');
    }

    public function destroyModel(Island $island)
    {
        $this->authorize('update', $island);
        $island->clearMediaCollection('model');

        return back()->with('status', '3D scan removed.');
    }
}
