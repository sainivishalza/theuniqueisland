<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Support\StoryScenes;
use App\Support\Tour;
use App\Support\Valuation;

/** The cinematic "Island Story" page of a live island whose owner switched it on. Everything on it comes from the island's own data. */
class StoryController extends Controller
{
    public function show(string $slug, Tour $tourBuilder, StoryScenes $storyScenes)
    {
        // Staff may look at the story of any island, hidden drafts included, before deciding to show it. Signed-in pages are never cached.
        $preview = (bool) auth()->user()?->hasAnyRole(['super_admin', 'admin']);
        $island = ($preview ? Island::query() : Island::live()->where('story_enabled', true))->where('slug', $slug)
            ->with(['host.user', 'country', 'media'])
            ->firstOrFail();

        $photos = $island->getMedia('photos');
        $tour = $tourBuilder->for($island);
        $scenes = $storyScenes->for($island, $tour, $photos);
        $valuation = $island->sale_price ? app(Valuation::class)->estimate($island) : null;

        $response = response()->view('islands.story', compact('island', 'photos', 'tour', 'scenes', 'valuation'));

        return auth()->check() ? $response : $response->header('X-Offline-OK', '1');
    }
}
