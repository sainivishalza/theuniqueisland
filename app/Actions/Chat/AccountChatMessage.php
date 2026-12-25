<?php

namespace App\Actions\Chat;

use App\Actions\Agent\ChatReply;
use App\Actions\Agent\HandOff;
use App\Models\AgentChat;
use App\Models\AgentDraft;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\TeamAnsweredChat;
use App\Support\Agent\AgentBrain;
use Illuminate\Support\Str;

/**
 * A signed-in customer writes in "Ask us" in their account. The agent answers first, straight away, with the same rules as the chat box.
 * When it hands over (an offer, money talk beyond the listing price, a visit, a lawyer, or its judgement that a person is needed), or when
 * the agent is off, the chat goes to Admin, Inbox, Site chat, where our team answers in the same chat.
 *
 * Returns ['state' => answer | handed_off | waiting | limit | busy, 'chat' => AgentChat].
 */
class AccountChatMessage
{
    public function __construct(private ChatReply $reply, private HandOff $handOff, private AgentBrain $brain) {}

    /** The customer's open chat, or a new one. */
    public static function chatFor(User $user): AgentChat
    {
        return AgentChat::where('user_id', $user->id)->latest('id')->first()
            ?? AgentChat::create(['token' => (string) Str::uuid(), 'user_id' => $user->id, 'email' => Str::lower($user->email), 'messages' => []]);
    }

    /** @return array{state: string, chat: AgentChat} */
    public function __invoke(User $user, string $text): array
    {
        $chat = self::chatFor($user);
        $text = trim(mb_substr($text, 0, 1000));

        if ($chat->handed_off_at) {
            $chat->update(['messages' => [...($chat->messages ?? []), ['role' => 'user', 'text' => $text, 'at' => now()->toIso8601String()]]]);
            self::fileInInbox($chat, $text, true);

            return ['state' => 'waiting', 'chat' => $chat];
        }
        if (! config('agent.enabled') || ! $this->brain->configured()) {
            $chat->update(['messages' => [...($chat->messages ?? []), ['role' => 'user', 'text' => $text, 'at' => now()->toIso8601String()]], 'handed_off_at' => now()]);
            $this->handOver($chat, 'The agent is off, so this chat came straight to you.');

            return ['state' => 'handed_off', 'chat' => $chat];
        }

        $result = ($this->reply)($chat, $text);
        $chat->refresh();
        if ($result['state'] === 'limit') {
            // A long chat goes to a person rather than stopping.
            $chat->update(['messages' => [...($chat->messages ?? []), ['role' => 'user', 'text' => $text, 'at' => now()->toIso8601String()]], 'handed_off_at' => now()]);
            $this->handOver($chat, 'A long chat: the customer may need a person now.');

            return ['state' => 'handed_off', 'chat' => $chat];
        }
        if ($result['state'] === 'handed_off') {
            // ChatReply already told the owner; the chat now also waits in the inbox, where the answer goes back into this chat.
            AgentDraft::where('source_type', 'chat')->where('source_id', $chat->id)->whereNull('to_email')->update(['to_email' => $chat->email]);
            self::fileInInbox($chat, $text, true);
        }

        return ['state' => $result['state'], 'chat' => $chat];
    }

    /** Our team's answer from Admin, Inbox. It shows in the customer's chat, and they get an email that it is there. */
    public static function teamReply(AgentChat $chat, string $text): void
    {
        $chat->update(['messages' => [...($chat->messages ?? []), ['role' => 'team', 'text' => trim($text), 'at' => now()->toIso8601String()]]]);
        self::fileInInbox($chat, $text, false);
        $chat->user?->notify(new TeamAnsweredChat);
    }

    public static function fileInInbox(AgentChat $chat, string $text, bool $incoming): void
    {
        $chat->loadMissing('user');
        $conversation = Conversation::record('site', 'chat:'.$chat->id, $chat->user?->name ?: 'Customer', ($incoming ? 'Customer: ' : 'Team: ').$text, now(), $incoming);
        if ($incoming) {
            $conversation->learnBuyer();
        }
    }

    private function handOver(AgentChat $chat, string $reason): void
    {
        $draft = AgentDraft::create([
            'source_type' => 'chat', 'source_id' => $chat->id, 'to_email' => $chat->email, 'subject' => 'Your question on The Unique Island',
            'incoming' => Str::limit(collect($chat->messages)->map(fn (array $m) => ($m['role'] === 'user' ? 'Customer: ' : 'Us: ').$m['text'])->implode("\n\n"), 20000, ''),
            'status' => 'handed_off', 'handoff_reason' => $reason,
        ]);
        ($this->handOff)($draft);
        $messages = $chat->messages ?? [];
        self::fileInInbox($chat, (string) (end($messages)['text'] ?? ''), true);
    }
}
