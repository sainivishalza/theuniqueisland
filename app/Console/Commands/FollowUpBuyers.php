<?php

namespace App\Console\Commands;

use App\Models\Deal;
use App\Models\EmailPreference;
use App\Models\Enquiry;
use App\Models\EnquiryStart;
use App\Notifications\BuyerNote;
use App\Settings\PanelSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Once a day: the one-question survey to buyers whose deal was lost, or whose enquiry went quiet for 60 days and who agreed to a
 * follow-up; and one reminder to signed-in buyers who started a message to a seller and never sent it. Each only when switched on
 * in System, Panels and allowed by the buyer's email choices. Each person gets each email once.
 */
class FollowUpBuyers extends Command
{
    protected $signature = 'buyers:follow-up';

    protected $description = 'Send the lost-deal survey and the unsent-message reminder, once each';

    public function handle(PanelSettings $panels): int
    {
        $sent = 0;
        if ($panels->lost_survey) {
            foreach (Deal::where('stage', 'lost')->whereNull('survey_sent_at')->where('updated_at', '<=', now()->subDays(2))->where('updated_at', '>=', now()->subDays(60))->limit(50)->get() as $deal) {
                $deal->forceFill(['survey_sent_at' => now()])->saveQuietly();
                $sent += $this->survey($deal->buyer_email, $deal->buyer_name, ['deal' => $deal->id]);
            }
            $enquiries = Enquiry::where('follow_up_consent', true)->where('type', 'buy')->where('status', '!=', 'flagged')->whereNull('survey_sent_at')
                ->whereBetween('created_at', [now()->subDays(75), now()->subDays(60)])->whereDoesntHave('deal')->limit(50)->get();
            foreach ($enquiries as $enquiry) {
                $enquiry->forceFill(['survey_sent_at' => now()])->saveQuietly();
                $sent += $this->survey($enquiry->email, $enquiry->name, ['enquiry' => $enquiry->id]);
            }
        }
        if ($panels->abandoned_reminder) {
            $starts = EnquiryStart::whereNull('reminded_at')->whereBetween('started_at', [now()->subDays(3), now()->subDay()])->with(['user', 'island'])->limit(100)->get();
            foreach ($starts as $start) {
                $start->update(['reminded_at' => now()]);
                $user = $start->user;
                $island = $start->island;
                if (! $user || ! $island || $island->status !== 'live' || Enquiry::where('user_id', $user->id)->where('island_id', $island->id)->exists() || ! EmailPreference::allows($user->email, 'reminders')) {
                    continue;
                }
                Notification::route('mail', $user->email)->notify(new BuyerNote($user->email, 'Your message about '.$island->getTranslation('title', 'en'), 'Hello '.$user->name,
                    ['You started writing to the seller of '.$island->getTranslation('title', 'en').' but the message was not sent. It only takes a minute to finish.'], 'Finish my message', route('islands.show', $island->slug).'#enquire'));
                $sent++;
            }
        }
        $this->info($sent.' email(s) sent.');

        return self::SUCCESS;
    }

    /** @param array<string, int> $target */
    private function survey(?string $email, ?string $name, array $target): int
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! EmailPreference::allows($email, 'surveys')) {
            return 0;
        }
        Notification::route('mail', $email)->notify(new BuyerNote($email, 'One quick question', 'Hello '.($name ?: 'there'),
            ['You looked at a private island with us. If you decided not to buy, what stopped you? One click is enough, and it helps us show better islands.'], 'Answer in one click', URL::temporarySignedRoute('survey', now()->addDays(30), $target)));

        return 1;
    }
}
