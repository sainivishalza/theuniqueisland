<?php

namespace App\Support\Agent;

/** Whether the public chat box is shown: switched on, and at least one AI provider set up. */
class ChatBox
{
    public static function shown(): bool
    {
        return config('agent.enabled') && config('agent.chat_enabled') && app(AgentBrain::class)->configured();
    }
}
