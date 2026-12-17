<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavouriteController extends Controller
{
    public function toggle(Request $request, Island $island)
    {
        $request->user()->favourites()->toggle($island->id);

        return view('islands.partials.favourite', ['island' => $island, 'favourited' => $request->user()->favourites()->whereKey($island->id)->exists()]);
    }

    public function index(Request $request)
    {
        return view('account.favourites', [
            'islands' => $request->user()->favourites()->live()->forCards()->with(['country', 'media'])->get(),
            'notes' => DB::table('favourites')->where('user_id', $request->user()->id)->pluck('note', 'island_id'),
        ]);
    }

    /** A private note on a saved island ("ask about the dock", "partner prefers this one"). Only its owner can see it. */
    public function note(Request $request, Island $island)
    {
        $data = $request->validate(['note' => 'nullable|string|max:500']);
        abort_unless($request->user()->favourites()->whereKey($island->id)->exists(), 404);

        $request->user()->favourites()->updateExistingPivot($island->id, ['note' => filled($data['note'] ?? null) ? trim($data['note']) : null]);

        return back()->with('status', 'Note saved.');
    }

    public function priceAlerts(Request $request)
    {
        $data = $request->validate(['price_alerts' => 'required|boolean']);
        $request->user()->forceFill(['price_alerts' => (bool) $data['price_alerts']])->save();

        return back()->with('status', $data['price_alerts'] ? 'You will get an email when a saved island gets cheaper.' : 'Price emails are off.');
    }
}
