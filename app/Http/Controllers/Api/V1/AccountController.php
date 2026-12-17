<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\EnquiryResource;
use App\Http\Resources\V1\IslandResource;
use App\Http\Resources\V1\ReviewResource;
use App\Http\Resources\V1\SavedSearchResource;
use App\Models\Island;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    /** Islands the user saved. */
    public function favourites(Request $request)
    {
        return IslandResource::collection($request->user()->favourites()->live()->with(['country', 'host', 'media'])->paginate(20));
    }

    /** Save an island (idempotent). */
    public function addFavourite(Request $request, string $slug)
    {
        $request->user()->favourites()->syncWithoutDetaching([Island::live()->where('slug', $slug)->firstOrFail()->id]);

        return response()->noContent();
    }

    public function removeFavourite(Request $request, string $slug)
    {
        $request->user()->favourites()->detach(Island::where('slug', $slug)->value('id'));

        return response()->noContent();
    }

    public function savedSearches(Request $request)
    {
        return SavedSearchResource::collection($request->user()->savedSearches()->latest()->get());
    }

    /** Save a search; the `filters` object accepts the same keys as GET /islands. */
    public function storeSavedSearch(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'filters' => 'required|array', 'email_alerts' => 'boolean']);
        $search = $request->user()->savedSearches()->create(['name' => $data['name'], 'filters' => $data['filters'], 'email_alerts' => $data['email_alerts'] ?? true]);

        return (new SavedSearchResource($search))->response()->setStatusCode(201);
    }

    public function destroySavedSearch(Request $request, int $id)
    {
        $request->user()->savedSearches()->findOrFail($id)->delete();

        return response()->noContent();
    }

    /** Enquiries the user sent. */
    public function enquiries(Request $request)
    {
        return EnquiryResource::collection($request->user()->enquiries()->with('island')->latest()->paginate(20));
    }

    public function reviews(Request $request)
    {
        return ReviewResource::collection($request->user()->reviews()->with('island')->latest()->get());
    }

    /** Review an island once your enquiry about it has been marked completed by the host. Reviews start pending. */
    public function storeReview(Request $request, string $slug)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();
        $user = $request->user();

        $eligible = $island->enquiries()->where('status', 'completed')->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->exists();
        abort_unless($eligible, 403, 'You can review an island after your enquiry has been completed.');
        abort_if($island->reviews()->where('user_id', $user->id)->exists(), 409, 'You already reviewed this island.');

        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'nullable|string|max:2000']);

        return (new ReviewResource($island->reviews()->create($data + ['user_id' => $user->id, 'status' => 'pending'])))->response()->setStatusCode(201);
    }
}
