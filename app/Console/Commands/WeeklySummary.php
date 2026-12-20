<?php

namespace App\Console\Commands;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\MailMessage;
use App\Settings\SiteSettings;
use Illuminate\Console\Command;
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
            '',
            'Visitor numbers are in Google Analytics.',
        ];
        Mail::raw("Last 7 days on your site:\n\n".implode("\n", $lines), fn ($message) => $message->to($site->contact_email)->subject('Weekly summary'));
        $this->info('Sent.');

        return self::SUCCESS;
    }
}
