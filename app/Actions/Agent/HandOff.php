<?php

namespace App\Actions\Agent;

use App\Models\AgentDraft;
use App\Models\Conversation;
use App\Models\Task;
use App\Notifications\DealNeedsYou;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** Gives a conversation to the owner: the agent stops on that deal, a task is added for today and the owner gets an email. */
class HandOff
{
    public function __construct(private SiteSettings $site) {}

    public function __invoke(AgentDraft $draft): void
    {
        $draft->deal?->update(['agent_paused_at' => now()]);
        $this->task($draft);
        if ($to = config('agent.alert_email') ?: $this->site->contact_email) {
            Notification::route('mail', $to)->notify(new DealNeedsYou($draft));
        }
    }

    /** One open task for each person: a second message from them updates it instead of adding another. */
    private function task(AgentDraft $draft): void
    {
        $conversation = $draft->conversation_id ? Conversation::find($draft->conversation_id)
            : ($draft->source_type === 'chat' ? Conversation::where('channel', 'site')->where('contact_key', 'chat:'.$draft->source_id)->first() : null);
        $who = $conversation?->contact_name ?: $draft->to_email ?: 'a website visitor';
        $task = ($conversation ? Task::whereNull('done_at')->where('conversation_id', $conversation->id)->first() : null) ?? new Task(['due_on' => today()]);
        $task->fill([
            'title' => Str::limit('Reply to '.$who, 200, ''), 'note' => $draft->handoff_reason,
            'conversation_id' => $conversation?->id, 'deal_id' => $draft->deal_id, 'host_id' => $draft->host_id,
        ])->save();
    }
}
