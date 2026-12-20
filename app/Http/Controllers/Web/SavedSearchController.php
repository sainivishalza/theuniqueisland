<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Currency;
use Illuminate\Http\Request;

class SavedSearchController extends Controller
{
    public function index(Request $request)
    {
        return view('account.searches', ['searches' => $request->user()->savedSearches()->latest()->get()]);
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:80', 'listing' => 'nullable|in:sale,rent']);

        $filters = array_filter(
            $request->except(['_token', 'name', 'email_alerts', 'page']),
            fn ($v) => $v !== null && $v !== '' && $v !== []
        );

        $request->user()->savedSearches()->create([
            'name' => $request->input('name'),
            'filters' => isset($filters['min_price']) || isset($filters['max_price']) ? $filters + ['price_currency' => Currency::current()] : $filters,
            'email_alerts' => $request->boolean('email_alerts', true),
        ]);

        return redirect()->route('searches.index')->with('status', 'Search saved. We will email you about new matches.');
    }

    /** Switch a saved search between the daily digest and an instant email for each new match. */
    public function frequency(Request $request, int $id)
    {
        $data = $request->validate(['alert_frequency' => 'required|in:daily,instant']);
        $request->user()->savedSearches()->whereKey($id)->firstOrFail()->update($data);

        return back()->with('status', 'Alert frequency updated.');
    }

    public function destroy(Request $request, int $id)
    {
        $request->user()->savedSearches()->whereKey($id)->delete();

        return back();
    }
}
