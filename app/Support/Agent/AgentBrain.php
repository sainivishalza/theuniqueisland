<?php

namespace App\Support\Agent;

/**
 * The AI model behind the agent, behind one method so the rest of the site never talks to an AI service directly.
 *
 * Interface: `answer(system, messages) -> AgentAnswer`; throws AgentUnavailable when no provider is set up or none answered.
 * `messages` is a conversation of ['role' => 'user'|'assistant', 'content' => string]. Tests bind a fake.
 */
interface AgentBrain
{
    public function configured(): bool;

    /** @param array<int, array{role: string, content: string}> $messages */
    public function answer(string $system, array $messages): AgentAnswer;
}
