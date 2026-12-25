<?php

namespace App\Support\Agent;

use App\Models\AgentDraft;
use App\Models\Host;
use App\Models\OutreachLead;
use App\Models\OutreachSuppression;
use App\Models\Provider;

/**
 * The rules for emails we start ourselves (invitations to brokers, owners and lawyers, and their one follow-up).
 * Each one is a draft a person sends (or, for firms the finder found, sent automatically when that is switched on); at most config('agent.outreach_per_day') go out a day; anyone who said no is never written to again.
 */
class Outreach
{
    public const TYPES = ['invite', 'followup', 'lawyer', 'lead_invite', 'lead_followup'];

    public static function cap(): int
    {
        return max(1, (int) config('agent.outreach_per_day', 20));
    }

    public static function sentToday(): int
    {
        return AgentDraft::whereIn('source_type', self::TYPES)->where('status', 'sent')->where('reviewed_at', '>=', today())->count();
    }

    /** Why this outreach email may not go now, or null when it may. */
    public static function blocked(AgentDraft $draft): ?string
    {
        if (! in_array($draft->source_type, self::TYPES, true)) {
            return null;
        }
        if (self::sentToday() >= self::cap()) {
            return 'Today\'s limit of '.self::cap().' outreach emails is reached. Send this one tomorrow.';
        }
        if (OutreachSuppression::blocks($draft->to_email)) {
            return 'This address said no thanks or bounced. It is not written to again.';
        }
        if (str_starts_with($draft->source_type, 'lead_')) {
            $lead = OutreachLead::find($draft->source_id);
            if (! $lead || in_array($lead->status, ['declined', 'bounced'], true)) {
                return 'This firm said no thanks, or its address bounced. It is not written to again.';
            }
            if ($draft->source_type === 'lead_invite' && $lead->status !== 'found') {
                return 'This firm has already been written to.';
            }

            return $draft->source_type === 'lead_followup' && ($lead->status !== 'contacted' || $lead->followed_up_at) ? 'This firm has answered or already had a follow-up.' : null;
        }
        if ($draft->source_type === 'lawyer') {
            $lawyer = Provider::find($draft->source_id);

            return ! $lawyer || $lawyer->invite_status === 'declined' ? 'This lawyer asked not to be contacted.' : null;
        }
        $host = Host::find($draft->source_id);
        if (! $host || $host->permission_status === 'refused' || $host->email_bounced_at) {
            return 'This broker said no, or their address bounced. They are not written to again.';
        }
        if ($draft->source_type === 'invite' && $host->permission_status !== 'not_contacted') {
            return 'This broker has already been written to.';
        }
        if ($draft->source_type === 'followup' && ($host->permission_status !== 'sent' || $host->followed_up_at)) {
            return 'This broker has answered or already had a follow-up.';
        }

        return null;
    }
}
