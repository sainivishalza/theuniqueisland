<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Models\IslandAvailability;
use App\Models\IslandCalendarFeed;
use App\Models\IslandSeasonalPrice;
use App\Support\CalendarImporter;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function index(Island $island)
    {
        $this->authorize('update', $island);

        return view('host.availability', ['island' => $island, 'blocks' => $island->availability()->orderBy('date_from')->get(), 'feeds' => IslandCalendarFeed::where('island_id', $island->id)->get(), 'seasons' => $island->seasonalPrices]);
    }

    public function storeSeason(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $data = $request->validate(['label' => 'required|string|max:60', 'date_from' => 'required|date', 'date_to' => 'required|date|after_or_equal:date_from', 'price_night' => 'required|numeric|min:1|max:10000000']);
        abort_if($island->seasonalPrices()->count() >= 12, 422, 'You can set up to 12 seasonal prices.');

        $island->seasonalPrices()->create($data);

        return back()->with('status', 'Seasonal price added.');
    }

    public function destroySeason(Island $island, IslandSeasonalPrice $season)
    {
        $this->authorize('update', $island);
        abort_unless($season->island_id === $island->id, 404);
        $season->delete();

        return back()->with('status', 'Seasonal price removed.');
    }

    public function storeFeed(Request $request, Island $island, CalendarImporter $importer)
    {
        $this->authorize('update', $island);
        $data = $request->validate(['url' => ['required', 'string', 'max:500', fn ($attr, $value, $fail) => ($problem = $importer->problem($value)) ? $fail($problem) : null]]);
        abort_if(IslandCalendarFeed::where('island_id', $island->id)->count() >= 3, 422, 'You can link up to 3 calendars per island.');

        $feed = IslandCalendarFeed::create(['island_id' => $island->id, 'url' => $data['url']]);
        $count = $importer->sync($feed);

        return back()->with('status', $feed->fresh()->last_error ? 'Calendar saved, but: '.$feed->fresh()->last_error : "Calendar linked. {$count} booked period(s) imported.");
    }

    public function syncFeed(Island $island, IslandCalendarFeed $feed, CalendarImporter $importer)
    {
        $this->authorize('update', $island);
        abort_unless($feed->island_id === $island->id, 404);
        $importer->sync($feed);

        return back()->with('status', $feed->fresh()->last_error ? 'Could not refresh: '.$feed->fresh()->last_error : 'Calendar refreshed.');
    }

    public function destroyFeed(Island $island, IslandCalendarFeed $feed)
    {
        $this->authorize('update', $island);
        abort_unless($feed->island_id === $island->id, 404);
        $feed->delete(); // its imported dates go with it

        return back()->with('status', 'Calendar unlinked.');
    }

    public function store(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $d = $request->validate([
            'date_from' => 'required|date|after_or_equal:today',
            'date_to' => 'required|date|after_or_equal:date_from',
            'status' => 'required|in:blocked,booked',
        ]);

        $island->availability()->create($d);

        return back()->with('status', 'Dates blocked.');
    }

    public function destroy(Island $island, IslandAvailability $block)
    {
        $this->authorize('update', $island);
        abort_unless($block->island_id === $island->id, 404);
        $block->delete();

        return back()->with('status', 'Dates released.');
    }
}
