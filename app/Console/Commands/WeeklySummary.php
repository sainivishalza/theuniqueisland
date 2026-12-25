<?php

namespace App\Console\Commands;

use App\Models\AgentDraft;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Settings\SiteSettings;
use App\Support\Agent\Outreach;
use App\Support\CommissionForecast;
use App\Support\ListingGoal;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class WeeklySummary extends Command
{
    protected $signature = 'summary:weekly';

    protected $description = "Email last week's numbers to the site's address";

    public function handle(SiteSettings $site): int
    {
        if (! $site->contact_email) {
            return self::SUCCESS;
        }
        $from = now()->subDays(7);
        $lines = [
            'Island page views: '.(int) DB::table('island_view_days')->where('day', '>=', $from->toDateString())->sum('views'),
            'Enquiries: '.Enquiry::where('created_at', '>=', $from)->where('status', '!=', 'flagged')->count(),
            'Emails and replies received: '.MailMessage::where('direction', 'in')->where('sent_at', '>=', $from)->count().' ('.MailMessage::where('direction', 'in')->whereNull('read_at')->count().' unread)',
            'Brokers who agreed this week: '.Host::where('permission_status', 'agreed')->where('permission_at', '>=', $from)->count().' | agreed in total: '.Host::where('permission_status', 'agreed')->count().' | waiting for an answer: '.Host::where('permission_status', 'sent')->count(),
            'Open deals: '.Deal::whereNotIn('stage', ['closed', 'lost'])->count(),
            'New buyers this week: '.Deal::where('created_at', '>=', $from)->count().' | deals closed this week: '.Deal::where('stage', 'closed')->where('updated_at', '>=', $from)->count(),
            'New brokers this week: '.Host::where('is_broker', true)->where('created_at', '>=', $from)->count(),
            'Commission waiting to be received (US dollars): '.number_format(CommissionForecast::summary()['waiting']),
            ListingGoal::line(),
            'New live listings this week: '.Island::where('status', 'live')->where('published_at', '>=', $from)->count().' | invitations and follow-ups sent: '.AgentDraft::whereIn('source_type', Outreach::TYPES)->where('status', 'sent')->where('reviewed_at', '>=', $from)->count()
                .' | waiting for you in AI agent: '.AgentDraft::whereIn('status', ['draft', 'handed_off'])->count(),
            $this->drafts($from),
            '',
            'Visitor numbers are in Google Analytics.',
        ];
        Mail::raw("Last 7 days on your site:\n\n".implode("\n", $lines), fn ($message) => $message->to($site->contact_email)->subject('Weekly summary'));
        $this->info('Sent.');

        return self::SUCCESS;
    }

    /** How good the AI's drafts were: many edited or dropped ones mean it writes badly somewhere. */
    private function drafts(Carbon $from): string
    {
        $reviewed = AgentDraft::where('reviewed_at', '>=', $from)->whereNotIn('source_type', Outreach::TYPES)->get(['status', 'body', 'original_body', 'reviewed_by']);
        $sent = $reviewed->where('status', 'sent')->whereNotNull('original_body');
        $unchanged = $sent->filter(fn (AgentDraft $d) => $d->body === $d->original_body)->count();
        $dropped = $reviewed->where('status', 'discarded');

        return 'AI drafts: sent unchanged: '.$unchanged.' | sent after your edit: '.($sent->count() - $unchanged)
            .' | dropped by you: '.$dropped->whereNotNull('reviewed_by')->count().' | dropped on their own: '.$dropped->whereNull('reviewed_by')->count();
    }
}
