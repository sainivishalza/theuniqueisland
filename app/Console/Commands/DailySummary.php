<?php

namespace App\Console\Commands;

use App\Models\AgentDraft;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\SocialPost;
use App\Models\Task;
use App\Settings\SiteSettings;
use App\Support\ListingCheck;
use App\Support\ListingGoal;
use App\Support\ReplyTime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** A short morning email to the owner: what needs them today, what came in, and the progress toward 1,000 listings. */
class DailySummary extends Command
{
    protected $signature = 'summary:daily';

    protected $description = 'Email the owner a short morning summary';

    public function handle(SiteSettings $site): int
    {
        $to = config('agent.alert_email') ?: $site->contact_email;
        if (! $to || ! config('agent.daily_summary', true)) {
            return self::SUCCESS;
        }
        $since = now()->subDay();
        $needsYou = [
            'Conversations handed to you: '.AgentDraft::where('status', 'handed_off')->count(),
            'Replies waiting for you to check and send: '.AgentDraft::where('status', 'draft')->count(),
            'Tasks due today or earlier: '.Task::whereNull('done_at')->whereDate('due_on', '<=', today())->count(),
            'Viewings asked for, not yet confirmed: '.Deal::whereNotNull('viewing_requested_at')->where('stage', 'viewing')->where('viewing_requested_at', '>=', now()->subDays(14))->count(),
            'Social posts waiting for you: '.SocialPost::where('status', 'draft')->count(),
        ];
        $newLive = Island::where('status', 'live')->where('published_at', '>=', $since)->get();
        $came = [
            'New enquiries: '.Enquiry::where('created_at', '>=', $since)->where('status', '!=', 'flagged')->count().' (held as possible scams: '.Enquiry::where('created_at', '>=', $since)->where('status', 'flagged')->count().')',
            'Emails received: '.MailMessage::notFromSite()->where('direction', 'in')->where('sent_at', '>=', $since)->where('is_spam', false)->count().' (spam held: '.MailMessage::where('direction', 'in')->where('sent_at', '>=', $since)->where('is_spam', true)->count().')',
            'New live listings: '.$newLive->count().($newLive->isNotEmpty() ? ' ('.$newLive->filter(fn (Island $i) => ListingCheck::problems($i) !== [])->count().' with details to fix)' : ''),
            ReplyTime::line(),
        ];
        $body = "Good morning.\n\nWhat needs you:\n- ".implode("\n- ", $needsYou)."\n\nLast 24 hours:\n- ".implode("\n- ", $came)."\n\n".ListingGoal::line()."\n\nEverything is in Admin: ".url('/admin');
        Mail::raw($body, fn ($message) => $message->to($to)->subject('Your morning summary'));
        $this->info('Sent.');

        return self::SUCCESS;
    }
}
