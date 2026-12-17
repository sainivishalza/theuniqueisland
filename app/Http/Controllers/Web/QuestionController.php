<?php

namespace App\Http\Controllers\Web;

use App\Actions\Questions\AskQuestion;
use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Rules\Turnstile;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function store(Request $request, string $slug, AskQuestion $ask)
    {
        $island = Island::live()->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['question' => 'required|string|min:10|max:500', 'asker_name' => 'nullable|string|max:80', 'cf-turnstile-response' => [new Turnstile]]);

        $ask($island, $data['question'], $data['asker_name'] ?? null);

        // The same answer whether it was kept, held or screened out.
        return back()->with('status', 'Thank you. The host will see your question; if they answer it, it will appear on this page.');
    }
}
