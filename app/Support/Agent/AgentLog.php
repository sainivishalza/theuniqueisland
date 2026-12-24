<?php

namespace App\Support\Agent;

use Illuminate\Database\Eloquent\Model;

/**
 * The agent's own log, in Admin, Activity, under "agent": every draft, hand-over, held spam, stage move, send and post.
 * It records what happened and to which record, never the text of anyone's message.
 */
class AgentLog
{
    public const EVENTS = ['drafted' => 'Wrote a draft', 'handed_off' => 'Handed to you', 'spam_held' => 'Held as spam', 'stage_moved' => 'Moved a deal forward',
        'sent' => 'Reply sent by a person', 'match_drafted' => 'Drafted a new-island note', 'quiet_drafted' => 'Drafted a follow-up', 'viewing_requested' => 'Viewing requested',
        'meeting_requested' => 'Partner meeting requested', 'post_published' => 'Social post published', 'newsletter_drafted' => 'Drafted a newsletter'];

    /** @param array<string, scalar|null> $properties */
    public static function record(string $event, ?Model $subject = null, array $properties = []): void
    {
        rescue(function () use ($event, $subject, $properties) {
            $log = activity('agent')->event($event)->withProperties($properties);
            if ($subject) {
                $log->performedOn($subject);
            }
            if (auth()->check()) {
                $log->causedBy(auth()->user());
            }
            $log->log(self::EVENTS[$event] ?? $event);
        }, null, false);
    }
}
