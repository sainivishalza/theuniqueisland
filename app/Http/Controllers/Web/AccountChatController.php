<?php

namespace App\Http\Controllers\Web;

use App\Actions\Chat\AccountChatMessage;
use App\Http\Controllers\Controller;
use App\Models\Island;
use App\Support\DealRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Ask us" in the customer's account: the agent answers first, and our team answers in the same chat when a person is needed. */
class AccountChatController extends Controller
{
    public function show(Request $request): View
    {
        $chat = AccountChatMessage::chatFor($request->user());
        if (! $chat->island_id && $request->filled('island') && ! $chat->messages) {
            $chat->update(['island_id' => Island::live()->where('slug', (string) $request->query('island'))->value('id')]);
        }
        $deals = DealRoom::dealsFor($request->user())->with('island')->latest('updated_at')->limit(5)->get();

        return view('account.assistant', ['chat' => $chat->load('island'), 'deals' => $deals]);
    }

    /** The messages alone, fetched every few seconds so our team's answer appears without a reload. */
    public function messages(Request $request): View
    {
        return view('account.partials.assistant-messages', ['chat' => AccountChatMessage::chatFor($request->user())]);
    }

    public function store(Request $request, AccountChatMessage $post): RedirectResponse
    {
        $data = $request->validate(['message' => 'required|string|min:1|max:1000']);
        $result = $post($request->user(), $data['message']);

        $note = match ($result['state']) {
            'handed_off' => __('Thank you. Our team will answer here soon, and we will email you when they do.'),
            'waiting' => __('Thank you. Our team will see this with your earlier messages.'),
            'busy' => __('The assistant is busy. Please try again in a minute.'),
            default => null,
        };

        return redirect()->route('account.assistant')->with('status', $note)->withFragment('latest');
    }
}
