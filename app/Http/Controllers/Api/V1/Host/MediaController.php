<?php

namespace App\Http\Controllers\Api\V1\Host;

use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaController extends Controller
{
    /** Upload photos (field `photos[]`, alt text required) and/or ownership documents (`documents[]`). */
    public function store(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $request->validate([
            'photos' => 'nullable|array|max:30', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:10240', 'alt' => 'required_with:photos|nullable|string|max:160',
            'documents' => 'nullable|array|max:10', 'documents.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        foreach ($request->file('photos', []) as $photo) {
            $island->addMedia($photo)->withCustomProperties(['alt' => $request->input('alt')])->toMediaCollection('photos');
        }
        foreach ($request->file('documents', []) as $doc) {
            $island->addMedia($doc)->toMediaCollection('documents');
        }

        return response()->json(['data' => ['photos' => $island->getMedia('photos')->count(), 'documents' => $island->getMedia('documents')->count()]], 201);
    }

    public function destroy(Island $island, Media $media)
    {
        $this->authorize('update', $island);
        abort_unless($media->model_type === Island::class && $media->model_id === $island->id, 404);
        $media->delete();

        return response()->noContent();
    }
}
