<?php

namespace App\Console\Commands;

use App\Models\Deal;
use App\Notifications\OutcomeQuestion;
use App\Settings\PanelSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class AskDealOutcomes extends Command
{
    protected $signature = 'deals:ask-outcome';

    protected $description = 'Ask broker and buyer whether it sold, 30, 90 and 180 days after the introduction';

    public function handle(PanelSettings $panels): int
    {
        if (! $panels->outcome_ask_broker && ! $panels->outcome_ask_buyer) {
            return self::SUCCESS;
        }
        $deals = Deal::whereNotIn('stage', ['closed', 'lost'])->where('introduced_at', '<=', now()->subDays(30))->with(['host.user', 'island'])->get();
        foreach ($deals as $deal) {
            $age = (int) $deal->introduced_at->diffInDays(now());
            // The latest round due; earlier missed rounds are not sent after it.
            $round = collect([180, 90, 30])->first(fn (int $days) => $age >= $days);
            if ($deal->outcome_asked_days >= $round) {
                continue;
            }
            $deal->forceFill(['outcome_asked_days' => $round])->save();
            if ($panels->outcome_ask_broker && ($to = $deal->host?->user?->email) && ! $deal->host->email_bounced_at) {
                Notification::route('mail', $to)->notify(new OutcomeQuestion($deal, 'broker'));
            }
            if ($panels->outcome_ask_buyer && $deal->buyer_email) {
                Notification::route('mail', $deal->buyer_email)->notify(new OutcomeQuestion($deal, 'buyer'));
            }
        }

        return self::SUCCESS;
    }
}
