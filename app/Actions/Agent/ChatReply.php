<?php

namespace App\Actions\Agent;

use App\Models\AgentChat;
use App\Models\AgentDraft;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\Agent\AgentUnavailable;
use App\Support\Agent\ChatListings;
use App\Support\Agent\Guardrails;
use Illuminate\Support\Str;

/**
 * Answers one message in the site's chat box. Answers are shown straight away, so the same hand-over rules as email apply,
 * and anything about offers, money, visits or terms goes to the owner, who replies by email once the visitor leaves an address.
 *
 * Returns ['state' => answer | handed_off | thanks | limit | busy, 'reply' => ?string]; the page shows its own words for every state but answer.
 */
class ChatReply
{
    private const EMAIL = '/[\w.+-]+@[\w-]+(\.[\w-]+)+/';

    public function __construct(private AgentBrain $brain, private AgentContext $context, private Guardrails $guard, private HandOff $handOff, private ChatListings $listings) {}

    /** A phone or WhatsApp number in the text: 8 to 15 digits, written with the usual spaces, dots, dashes or brackets. */
    public static function phone(string $text): ?string
    {
        if (! preg_match('/\+?\d[\d\s().-]{6,20}\d/', $text, $found)) {
            return null;
        }
        $digits = strlen(preg_replace('/\D/', '', $found[0]));

        return $digits >= 8 && $digits <= 15 ? trim($found[0]) : null;
    }

    /** @return array{state: string, reply: ?string} */
    public function __invoke(AgentChat $chat, string $text): array
    {
        $text = trim(mb_substr($text, 0, 1000));
        $messages = $chat->messages ?? [];

        if ($chat->handed_off_at) {
            if (! $chat->email && preg_match(self::EMAIL, $text, $found)) {
                $chat->update(['email' => Str::lower($found[0])]);
                AgentDraft::where('source_type', 'chat')->where('source_id', $chat->id)->update(['to_email' => Str::lower($found[0])]);

                return ['state' => 'thanks', 'reply' => null];
            }
            if (! $chat->phone && ($phone = self::phone($text))) {
                $chat->update(['phone' => $phone]);
                $draft = AgentDraft::where('source_type', 'chat')->where('source_id', $chat->id)->first();
                $draft?->update(['incoming' => Str::limit($draft->incoming."\n\nPhone or WhatsApp: ".$phone, 20000, '')]);

                return ['state' => 'thanks', 'reply' => null];
            }

            return ['state' => 'handed_off', 'reply' => null];
        }
        if (collect($messages)->where('role', 'user')->count() >= (int) config('agent.chat_max_messages', 12)) {
            return ['state' => 'limit', 'reply' => null];
        }

        $thread = collect($messages)->map(fn (array $m) => [$m['role'] === 'user' ? 'visitor' : 'us', $m['text']])->all();
        $messages[] = ['role' => 'user', 'text' => $text];
        $reason = $this->guard->handOffReason($text, null);
        $answer = null;
        // Away from an island page the AI gets the listings of the country being talked about.
        $found = $chat->island ? ['block' => '', 'amounts' => []]
            : $this->listings->for(collect($messages)->where('role', 'user')->pluck('text')->reverse()->values()->all());
        if (! $reason) {
            try {
                $answer = $this->brain->answer(AgentContext::system(chat: true), [['role' => 'user', 'content' => $this->context->prompt('website visitor', null, 'Chat on the website', $text, $chat->island, null, null, $thread, $found['block'])]]);
            } catch (AgentUnavailable) {
                $chat->update(['messages' => $messages]);

                return ['state' => 'busy', 'reply' => null];
            }
            if ($answer->handoff) {
                $reason = $answer->handoffReason ?: 'The agent was not sure how to answer.';
            } elseif ($problems = $this->guard->problems($answer->reply, [...AgentContext::amounts($chat->island), ...$found['amounts']])) {
                $reason = 'The chat answer broke a rule: '.implode('; ', $problems).'.';
            }
        }

        if ($reason) {
            $chat->update(['messages' => $messages, 'handed_off_at' => now()]);
            // A chat given back to the AI can be handed over again, so its one draft is reused.
            $draft = AgentDraft::updateOrCreate(['source_type' => 'chat', 'source_id' => $chat->id], [
                'reviewed_by' => null, 'reviewed_at' => null, 'host_id' => $chat->island?->host_id, 'subject' => 'Your question on The Unique Island',
                'incoming' => Str::limit(collect($messages)->map(fn (array $m) => ($m['role'] === 'user' ? 'Visitor: ' : 'Agent: ').$m['text'])->implode("\n\n"), 20000, ''),
                'status' => 'handed_off', 'handoff_reason' => Str::limit($reason, 500, ''), 'model' => $answer ? Str::limit($answer->model, 60, '') : null,
            ]);
            ($this->handOff)($draft);

            return ['state' => 'handed_off', 'reply' => null];
        }

        $messages[] = ['role' => 'assistant', 'text' => $answer->reply];
        $chat->update(['messages' => $messages]);

        return ['state' => 'answer', 'reply' => $answer->reply];
    }
}
