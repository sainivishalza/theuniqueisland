<?php

namespace App\Actions\Agent;

use App\Models\AgentDraft;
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
        Task::create([
            'title' => Str::limit('Reply yourself to '.($draft->to_email ?: 'a chat visitor').': '.$draft->handoff_reason, 200, ''),
            'due_on' => today(), 'deal_id' => $draft->deal_id, 'host_id' => $draft->host_id,
        ]);
        if ($to = config('agent.alert_email') ?: $this->site->contact_email) {
            Notification::route('mail', $to)->notify(new DealNeedsYou($draft));
        }
    }
}
