<?php

namespace App\Console\Commands;

use App\Actions\Agent\SendDraft;
use App\Actions\Outreach\DraftLeadInvitation;
use App\Actions\Outreach\FindLeads;
use App\Models\AgentDraft;
use App\Models\OutreachLead;
use App\Settings\OutreachSettings;
use App\Support\Agent\Outreach;
use App\Support\Agent\OutreachNotAllowed;
use Illuminate\Console\Command;

/**
 * Writes invitations to firms the finder found (law firms offering both property transfer and immigration first) and their one follow-up after a week without a reply.
 * With automatic sending on, it sends a few each hour, around the clock, never more than the daily limit; otherwise they wait in Admin, AI agent for a person.
 */
class SendOutreach extends Command
{
    protected $signature = 'outreach:send';

    protected $description = 'Write to found brokers and law firms (automatic or for approval, within the daily limit)';

    public function handle(DraftLeadInvitation $draft, SendDraft $send): int
    {
        if (! config('agent.enabled') || ! config('agent.outreach_enabled', true)) {
            $this->info('The agent or its outreach is off.');

            return self::SUCCESS;
        }
        $settings = app(OutreachSettings::class);
        $types = ['lead_invite', 'lead_followup'];
        $room = Outreach::cap() - Outreach::sentToday() - AgentDraft::whereIn('source_type', $types)->where('status', 'draft')->count();
        $due = OutreachLead::where('status', 'contacted')->whereNull('followed_up_at')->whereNotNull('email')
            ->where('contacted_at', '<=', now()->subDays(max(1, $settings->followup_days)))->oldest('contacted_at')->limit(max(0, $room))->get();
        foreach ($due as $lead) {
            $room -= $draft($lead, true) ? 1 : 0;
        }
        $new = OutreachLead::readyToInvite()->orderByRaw("kind = 'broker' desc")->orderByDesc('score')->oldest('id')->limit(max(0, $room))->get();
        foreach ($new as $lead) {
            // Firms found before the island check came in are checked again on what we kept from their site.
            if ($lead->kind === 'broker' && ! FindLeads::islandBroker($lead->listings ?? [])) {
                $lead->update(['status' => 'not_island']);

                continue;
            }
            $draft($lead);
        }
        if (! $settings->auto_send) {
            $this->info('Invitations are waiting in Admin, AI agent for your approval.');

            return self::SUCCESS;
        }
        // The day's limit is spread evenly over all 24 hours, since the firms are all over the world.
        $sent = 0;
        $perRun = max(1, (int) ceil(Outreach::cap() / 24));
        foreach (AgentDraft::whereIn('source_type', $types)->where('status', 'draft')->orderByRaw("source_type = 'lead_followup' desc")->oldest('id')->limit($perRun * 3)->get() as $item) {
            if ($sent >= $perRun) {
                break;
            }
            try {
                $send($item, null, (string) $item->subject, (string) $item->body);
                $sent++;
            } catch (OutreachNotAllowed $e) {
                if (Outreach::sentToday() >= Outreach::cap()) {
                    break;
                }
                $item->update(['status' => 'discarded', 'handoff_reason' => $e->getMessage()]);
            }
        }
        $this->info("{$sent} invitation(s) sent.");

        return self::SUCCESS;
    }
}
