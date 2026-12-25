<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The one-click answer to "did it sell?". The link is signed; opening it records nothing, pressing a button does. */
class DealOutcomeController extends Controller
{
    public const ANSWERS = ['sold' => 'It sold, or we agreed a sale', 'talking' => 'Still talking', 'no' => 'It is not going ahead'];

    public function show(Request $request, Deal $deal, string $who)
    {
        return view('pages.outcome', ['deal' => $deal, 'who' => $who, 'action' => $request->fullUrl(), 'answers' => self::ANSWERS]);
    }

    public function store(Request $request, Deal $deal, string $who)
    {
        $data = $request->validate(['answer' => ['required', 'in:'.implode(',', array_keys(self::ANSWERS))]]);
        $deal->forceFill([$who.'_answer' => $data['answer'], $who.'_answered_at' => now()])->save();
        if ($data['answer'] === 'sold' && $deal->stage !== 'closed') {
            Task::firstOrCreate(['deal_id' => $deal->id, 'done_at' => null, 'title' => Str::limit('The '.$who.' says deal #'.$deal->id.' sold: record the price and commission', 200, '')], ['due_on' => today(), 'host_id' => $deal->host_id]);
        }

        return back()->with('status', 'Thank you. Your answer is saved.');
    }
}
