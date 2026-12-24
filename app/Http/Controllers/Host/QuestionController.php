<?php

namespace App\Http\Controllers\Host;

use App\Http\Controllers\Controller;
use App\Models\IslandQuestion;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $questions = IslandQuestion::whereIn('island_id', $request->user()->host->islands()->select('id'))->where('status', '!=', 'hidden')->with('island')->latest()->paginate(20);

        return view('host.questions', compact('questions'));
    }

    public function answer(Request $request, IslandQuestion $question)
    {
        $this->own($request, $question);
        $data = $request->validate(['answer' => 'required|string|min:2|max:1500']);

        // With approval switched on (Admin, AI agent settings), the answer waits for the owner before it is shown.
        $approval = (bool) config('agent.qa_needs_approval', true);
        $question->update(['answer' => trim($data['answer']), 'status' => $approval ? 'review' : 'published', 'answered_at' => now()]);

        return back()->with('status', $approval ? 'Thank you. Our team checks the answer, then it appears on the island page.' : 'Answer published on the island page.');
    }

    public function hide(Request $request, IslandQuestion $question)
    {
        $this->own($request, $question);
        $question->update(['status' => 'hidden']);

        return back()->with('status', 'Question removed.');
    }

    private function own(Request $request, IslandQuestion $question): void
    {
        abort_unless($question->island && $question->island->host_id === $request->user()->host?->id, 404);
    }
}
