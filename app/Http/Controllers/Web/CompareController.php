<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    public function index(Request $request)
    {
        $slugs = array_slice(array_filter((array) $request->query('i')), 0, 3);

        return view('compare', ['islands' => Island::live()->whereIn('slug', $slugs)->with(['country', 'media'])->get()]);
    }
}
