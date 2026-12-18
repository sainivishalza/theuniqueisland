<?php

namespace App\Console\Commands;

use App\Models\Enquiry;
use App\Notifications\EnquiryFollowUp;
use App\Notifications\PostStayCheckIn;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/** One follow-up, seven days after an enquiry, and only to people who ticked the box. */
class SendEnquiryFollowUps extends Command
{
    public const AFTER_DAYS = 7;

    protected $signature = 'enquiries:follow-up';

    protected $description = 'Send the single follow-up email to people who asked for it';

    public function handle(): int
    {
        Enquiry::with('island')
            ->where('follow_up_consent', true)->whereNull('follow_up_sent_at')
            ->whereNotIn('status', ['flagged', 'closed', 'completed'])
            ->where('created_at', '<=', now()->subDays(self::AFTER_DAYS))->where('created_at', '>', now()->subDays(30))
            ->limit(100)->get()
            ->each(function (Enquiry $enquiry) {
                if ($enquiry->island?->status === 'live') {
                    Notification::route('mail', $enquiry->email)->notify(new EnquiryFollowUp($enquiry));
                }
                $enquiry->update(['follow_up_sent_at' => now()]);
            });

        // Two days after the dates they asked about, ask how it went. Same consent, sent once.
        Enquiry::with('island')
            ->where('follow_up_consent', true)->whereNull('post_stay_sent_at')->where('status', 'completed')
            ->whereDate('check_out', '<=', now()->subDays(2))->whereDate('check_out', '>', now()->subDays(30))
            ->limit(100)->get()
            ->each(function (Enquiry $enquiry) {
                if ($enquiry->island) {
                    Notification::route('mail', $enquiry->email)->notify(new PostStayCheckIn($enquiry));
                }
                $enquiry->update(['post_stay_sent_at' => now()]);
            });

        return self::SUCCESS;
    }
}
