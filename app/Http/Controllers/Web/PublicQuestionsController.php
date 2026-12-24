<?php

namespace App\Http\Controllers\Web;

use App\Actions\Questions\AskQuestion;
use App\Http\Controllers\Controller;
use App\Models\IslandQuestion;
use App\Rules\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Questions and answers about buying and renting islands, for visitors who would rather read than start a chat. */
class PublicQuestionsController extends Controller
{
    public function index(): View
    {
        $questions = IslandQuestion::published()->whereNull('island_id')->paginate(30);

        return view('questions.index', compact('questions'));
    }

    public function store(Request $request, AskQuestion $ask): RedirectResponse
    {
        $data = $request->validate(['question' => 'required|string|min:10|max:500', 'asker_name' => 'nullable|string|max:80', 'cf-turnstile-response' => [new Turnstile]]);
        $ask(null, $data['question'], $data['asker_name'] ?? null);

        return back()->with('status', __('Thank you. Once our team has answered and checked it, your question appears on this page.'));
    }
}
