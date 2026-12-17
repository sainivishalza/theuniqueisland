<?php

namespace App\Http\Controllers\Api\V1\Host;

use App\Actions\Islands\AttachIslandMedia;
use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    /** Upload photos (field `photos[]`, alt text required) and/or ownership documents (`documents[]`). */
    public function store(Request $request, Island $island, AttachIslandMedia $attach)
    {
        $this->authorize('update', $island);
        $request->validate(AttachIslandMedia::rules());

        $totals = $attach($island, $request->file('photos', []), $request->input('alt'), $request->file('documents', []));

        return response()->json(['data' => $totals], 201);
    }

    public function destroy(Island $island, Media $media)
    {
        $this->authorize('update', $island);
        abort_unless($media->model_type === Island::class && $media->model_id === $island->id, 404);
        $media->delete();

        return response()->noContent();
    }
}
