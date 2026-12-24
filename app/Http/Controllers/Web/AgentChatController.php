<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\ChatReply;
use App\Http\Controllers\Controller;
use App\Models\AgentChat;
use App\Models\Island;
use App\Support\Agent\ChatBox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** The chat box's one endpoint. A visitor's chat is found by the random token their browser keeps; no account is needed. */
class AgentChatController extends Controller
{
    public function __invoke(Request $request, ChatReply $reply): JsonResponse
    {
        abort_unless(ChatBox::shown(), 404);
        $data = $request->validate(['message' => ['required', 'string', 'max:1000'], 'token' => ['nullable', 'uuid'], 'island' => ['nullable', 'string', 'max:200']]);

        $key = 'agent-chat:'.sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, (int) config('agent.chat_daily_limit', 30))) {
            return response()->json(['state' => 'limit', 'reply' => null])->header('Cache-Control', 'no-store');
        }
        RateLimiter::hit($key, 86400);

        $chat = ! empty($data['token']) ? AgentChat::where('token', $data['token'])->first() : null;
        $chat ??= AgentChat::create([
            'token' => (string) Str::uuid(), 'messages' => [],
            'island_id' => ! empty($data['island']) ? Island::live()->where('slug', $data['island'])->value('id') : null,
        ]);

        return response()->json(['token' => $chat->token] + $reply($chat, $data['message']))->header('Cache-Control', 'no-store');
    }
}
