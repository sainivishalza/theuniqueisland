<?php

namespace App\Http\Controllers\Api\V1\Host;

use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Models\IslandAvailability;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function index(Island $island)
    {
        $this->authorize('update', $island);

        return response()->json(['data' => $island->availability()->orderBy('date_from')->get()->map(fn ($a) => ['id' => $a->id, 'from' => $a->date_from->toDateString(), 'to' => $a->date_to->toDateString(), 'status' => $a->status])]);
    }

    /** Block or mark booked a date range. */
    public function store(Request $request, Island $island)
    {
        $this->authorize('update', $island);
        $d = $request->validate(['date_from' => 'required|date|after_or_equal:today', 'date_to' => 'required|date|after_or_equal:date_from', 'status' => 'required|in:blocked,booked']);
        $block = $island->availability()->create($d);

        return response()->json(['data' => ['id' => $block->id, 'from' => $block->date_from->toDateString(), 'to' => $block->date_to->toDateString(), 'status' => $block->status]], 201);
    }

    public function destroy(Island $island, IslandAvailability $block)
    {
        $this->authorize('update', $island);
        abort_unless($block->island_id === $island->id, 404);
        $block->delete();

        return response()->noContent();
    }
}
