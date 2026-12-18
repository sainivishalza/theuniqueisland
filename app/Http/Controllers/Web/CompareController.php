<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Models\Shortlist;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CompareController extends Controller
{
    /** Most islands a comparison or shared shortlist holds. */
    public const MAX = 4;

    public function index(Request $request)
    {
        $slugs = array_slice(array_filter((array) $request->query('i'), 'is_string'), 0, self::MAX);

        return view('compare', ['islands' => Island::live()->whereIn('slug', $slugs)->withTourFlags()->with(['country', 'media'])->get(), 'shareSlugs' => $slugs]);
    }

    /** Saves the chosen islands under a short code, so the comparison can be sent to a partner or a lawyer. Holds no personal data. */
    public function share(Request $request)
    {
        $slugs = array_slice(array_values(array_filter((array) $request->input('i'), 'is_string')), 0, self::MAX);
        $valid = Island::live()->whereIn('slug', $slugs)->pluck('slug')->all();
        abort_if($valid === [], 422, 'Choose at least one island to share.');

        $shortlist = Shortlist::create(['code' => Str::lower(Str::random(10)), 'slugs' => $valid]);

        return redirect()->route('shortlist.show', $shortlist->code);
    }

    public function show(string $code)
    {
        $shortlist = Shortlist::where('code', $code)->firstOrFail();

        return view('compare', ['islands' => Island::live()->whereIn('slug', $shortlist->slugs)->withTourFlags()->with(['country', 'media'])->get(), 'shareSlugs' => [], 'shared' => true]);
    }
}
