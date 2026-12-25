<?php

namespace App\Console\Commands;

use App\Actions\Agent\SendDraft;
use App\Models\AgentDraft;
use App\Models\Deal;
use App\Models\MailMessage;
use App\Support\Agent\AgentLog;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * One gentle follow-up per deal, when the buyer has not answered our last email for some days. It is never written twice for the
 * same deal and it asks nothing of the buyer. With "send that follow-up by itself" on (Admin, AI agent) it goes out at once; otherwise
 * it waits as a draft for the owner to send.
 */
class FollowUpQuietBuyers extends Command
{
    protected $signature = 'agent:quiet-buyers';

    protected $description = 'One follow-up for buyers who went quiet (sent by itself, or a draft, as set in Admin, AI agent)';

    public function handle(SendDraft $send): int
    {
        if (! config('agent.enabled') || ! config('agent.quiet_followup', true)) {
            return self::SUCCESS;
        }
        $days = max(3, (int) config('agent.quiet_after_days', 7));
        $made = 0;
        $deals = Deal::with('island')->whereIn('stage', ['lead', 'viewing'])->whereNull('agent_paused_at')->whereNotNull('buyer_email')
            ->whereNotIn('id', AgentDraft::where('source_type', 'quiet')->select('source_id'))->limit(200)->get();
        foreach ($deals as $deal) {
            $email = Str::lower($deal->buyer_email);
            $lastOut = MailMessage::where('direction', 'out')->where('email', $email)->latest('sent_at')->first();
            if (! $lastOut || $lastOut->sent_at->gt(now()->subDays($days)) || $lastOut->sent_at->lt(now()->subDays(60))
                || MailMessage::where('direction', 'in')->where('email', $email)->where('sent_at', '>', $lastOut->sent_at)->exists()) {
                continue;
            }
            $first = Str::before(trim((string) $deal->buyer_name), ' ') ?: 'there';
            $draft = AgentDraft::create(['source_type' => 'quiet', 'source_id' => $deal->id, 'deal_id' => $deal->id, 'to_email' => $email,
                'subject' => 'Re: '.($deal->island?->getTranslation('title', 'en') ?: 'your island enquiry'), 'intent' => 'general', 'status' => 'draft',
                'body' => "Hi {$first},\n\nI wanted to check whether you still have questions about ".($deal->island?->getTranslation('title', 'en') ?: 'the island')
                    .". There is no rush at all. If you would like more details or a call with our team, just reply here.\n\nThe Unique Island team"]);
            AgentLog::record('quiet_drafted', $draft);
            if (config('agent.quiet_followup_auto', true)) {
                try {
                    $send($draft, null, $draft->subject, $draft->body);
                } catch (\Throwable $e) {
                    report($e); // stays a draft for the owner
                }
            }
            if (++$made >= 20) {
                break;
            }
        }
        $this->info("{$made} follow-up(s) drafted.");

        return self::SUCCESS;
    }
}
