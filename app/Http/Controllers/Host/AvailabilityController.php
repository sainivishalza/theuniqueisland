<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Models\IslandAvailability;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function index(Island $island)
    {
        $this->authorize('update', $island);

        return view('host.availability', ['island' => $island, 'blocks' => $island->availability()->orderBy('date_from')->get()]);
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
