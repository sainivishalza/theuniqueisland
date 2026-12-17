<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;

class FavouriteController extends Controller
{
    public function toggle(Request $request, Island $island)
    {
        $request->user()->favourites()->toggle($island->id);

        return view('islands.partials.favourite', ['island' => $island, 'favourited' => $request->user()->favourites()->whereKey($island->id)->exists()]);
    }

    public function index(Request $request)
    {
        return view('account.favourites', ['islands' => $request->user()->favourites()->live()->withRating()->with(['country', 'media'])->get()]);
    }
}
