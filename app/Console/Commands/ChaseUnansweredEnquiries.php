<?php

namespace App\Console\Commands;

use App\Models\Enquiry;
use App\Notifications\EnquiryUnanswered;
use App\Settings\SiteSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

#[Signature('enquiries:chase')]
#[Description('Remind hosts of enquiries nobody answered for 3 days, and tell our team after 7')]
class ChaseUnansweredEnquiries extends Command
{
    public const HOST_AFTER_DAYS = 3;

    public const TEAM_AFTER_DAYS = 7;

    public function handle(SiteSettings $site): int
    {
        $hosts = 0;
        $team = 0;
        $open = Enquiry::query()->visibleToHost()->where('status', 'new')->whereDoesntHave('replies')->with('island.host.user');

        (clone $open)->where('created_at', '<=', now()->subDays(self::HOST_AFTER_DAYS))->whereNull('chased_at')->each(function (Enquiry $e) use (&$hosts) {
            $e->island->host?->user?->notify(new EnquiryUnanswered($e));
            $e->forceFill(['chased_at' => now()])->save();
            $hosts++;
        });

        (clone $open)->where('created_at', '<=', now()->subDays(self::TEAM_AFTER_DAYS))->whereNull('escalated_at')->each(function (Enquiry $e) use (&$team, $site) {
            if ($site->contact_email) {
                Notification::route('mail', $site->contact_email)->notify(new EnquiryUnanswered($e, true));
            }
            $e->forceFill(['escalated_at' => now()])->save();
            $team++;
        });

        $this->info("Hosts reminded: {$hosts}, team told: {$team}");

        return self::SUCCESS;
    }
}
