<?php

namespace App\Actions\Agent;

use App\Models\IslandQuestion;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentContext;
use App\Support\Agent\AgentUnavailable;
use App\Support\Agent\Guardrails;
use Illuminate\Support\Facades\Cache;

/**
 * Writes an answer to a general public question for our team to approve. It is never published by the agent: it waits in
 * Admin, Questions as "waiting for your approval". A question the agent should not answer stays as it is, for a person.
 */
class DraftPublicAnswer
{
    public const EXTRA = <<<'TXT'

This question was asked on our public questions page. Your answer is shown to everyone once our team approves it, so answer in general terms for any reader, in two to five sentences, without a signature, a greeting, names, contact details or anything about one person's deal. Never name a price or amount.
TXT;

    public function __construct(private AgentBrain $brain, private AgentContext $context, private Guardrails $guard) {}

    public function __invoke(IslandQuestion $question): bool
    {
        if ($question->status !== 'pending' || $question->island_id || $this->guard->handOffReason($question->question, null)
            || ! Cache::add('public-answer-tried:'.$question->id, true, now()->addDay())) {
            return false; // a question the agent left alone is tried again at most once a day, to spare free AI limits
        }
        try {
            $answer = $this->brain->answer(AgentContext::system().self::EXTRA, [['role' => 'user', 'content' => $this->context->prompt('website visitor', null, 'Public question', $question->question, null, null, null, [])]]);
        } catch (AgentUnavailable) {
            return false;
        }
        if ($answer->handoff || $answer->intent === 'not_for_us' || $this->guard->problems($answer->reply)) {
            return false;
        }
        $question->update(['answer' => trim(preg_replace('/\n+The Unique Island team\s*$/', '', $answer->reply)), 'status' => 'review']);

        return true;
    }
}
