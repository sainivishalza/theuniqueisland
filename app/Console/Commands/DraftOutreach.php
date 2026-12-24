<?php

namespace App\Console\Commands;

use App\Actions\Agent\DraftInvitation;
use App\Models\AgentDraft;
use App\Models\Host;
use App\Models\Provider;
use App\Support\Agent\Outreach;
use Illuminate\Console\Command;

/**
 * Each morning, drafts invitations for brokers and lawyers not yet written to, up to the daily limit.
 * Nothing is sent: every invitation waits in Admin, AI agent for a person. Follow-ups are drafted by brokers:chase.
 */
class DraftOutreach extends Command
{
    protected $signature = 'agent:outreach';

    protected $description = 'Draft invitations to brokers and lawyers (a person sends each one)';

    public function handle(DraftInvitation $invite): int
    {
        if (! config('agent.enabled') || ! config('agent.outreach_enabled', true)) {
            $this->info('The agent or its outreach is off.');

            return self::SUCCESS;
        }
        // Never more waiting than a few days of sending.
        $room = Outreach::cap() * 3 - AgentDraft::whereIn('source_type', Outreach::TYPES)->where('status', 'draft')->count();
        $made = 0;

        $brokers = Host::where('is_broker', true)->where('permission_status', 'not_contacted')->whereNull('email_bounced_at')
            ->whereNotIn('id', AgentDraft::where('source_type', 'invite')->select('source_id'))->with('user')->oldest('id')->limit(max(0, $room))->get();
        foreach ($brokers as $host) {
            $made += $invite->forBroker($host) ? 1 : 0;
        }
        $lawyers = Provider::where('kind', 'lawyer')->where('invite_status', 'none')->where('is_published', false)->whereNotNull('email')
            ->whereNotIn('id', AgentDraft::where('source_type', 'lawyer')->select('source_id'))->oldest('id')->limit(max(0, $room - $made))->get();
        foreach ($lawyers as $lawyer) {
            $made += $invite->forLawyer($lawyer) ? 1 : 0;
        }
        $this->info("{$made} invitation(s) drafted.");

        return self::SUCCESS;
    }
}
