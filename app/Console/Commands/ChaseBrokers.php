<?php

namespace App\Console\Commands;

use App\Actions\Agent\DraftInvitation;
use App\Actions\Mail\BrokerMail;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use App\Support\ViewCounter;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;

/** Drafts one reminder for brokers who have not answered after 7 days, and asks brokers who agreed, monthly, whether their islands are still available. */
class ChaseBrokers extends Command
{
    protected $signature = 'brokers:chase';

    protected $description = 'Draft broker follow-ups and send monthly availability checks';

    public function handle(BrokerMail $mail): int
    {
        // One follow-up after 7 days, written as a draft that a person sends from Admin, AI agent: outreach never goes out on its own.
        foreach (Host::where('permission_status', 'sent')->whereNull('followed_up_at')->where('contacted_at', '<=', now()->subDays(7))->with('user')->limit(20)->get() as $host) {
            app(DraftInvitation::class)->forBroker($host, followUp: true);
        }

        $due = now()->subDays(30);
        $this->send($mail, 'monthly', 'availability_asked_at', Host::where('permission_status', 'agreed')->where('permission_at', '<=', $due)
            ->where(fn (Builder $q) => $q->whereNull('availability_asked_at')->orWhere('availability_asked_at', '<=', $due))
            ->where(fn (Builder $q) => $q->whereNull('availability_confirmed_at')->orWhere('availability_confirmed_at', '<=', $due)));

        $this->report($mail);
        $this->hideUnconfirmed();
        $this->remindDeals($mail);

        return self::SUCCESS;
    }

    /** Every week or month (System, Panels), brokers who agreed are told how their listings did over that time. */
    private function report(BrokerMail $mail): void
    {
        $days = in_array(app(PanelSettings::class)->broker_report_days, [7, 30], true) ? app(PanelSettings::class)->broker_report_days : 30;
        $hosts = Host::where('permission_status', 'agreed')->whereNull('email_bounced_at')->where('permission_at', '<=', now()->subDays($days))
            ->where(fn (Builder $q) => $q->whereNull('reported_at')->orWhere('reported_at', '<=', now()->subDays($days)->addHour()))->with('user')->limit(50)->get();
        foreach ($hosts as $host) {
            $ids = $host->islands()->pluck('id')->all();
            if (! $ids || ! $host->user?->email) {
                continue;
            }
            $views = array_sum(array_map('array_sum', app(ViewCounter::class)->series($ids, $days)));
            $enquiries = Enquiry::whereIn('island_id', $ids)->where('status', '!=', 'flagged')->where('created_at', '>=', now()->subDays($days))->count();
            try {
                $say = fn (string $text, array $values = []) => __($text, $values, $host->language);
                $period = $days === 7 ? $say('Your listings this week') : $say('Your listings in the last 30 days');
                $line = $days === 7 ? $say('This week your listings on The Unique Island had :views views and :enquiries enquiries.', ['views' => $views, 'enquiries' => $enquiries])
                    : $say('In the last 30 days your listings on The Unique Island had :views views and :enquiries enquiries.', ['views' => $views, 'enquiries' => $enquiries]);
                $mail->send($host->user->email, $period, $say('Hello :name', ['name' => $host->user->name]).'

'.$line.'

'.$say('Your page:').' '.$mail->link($host).'

The Unique Island');
                $host->update(['reported_at' => now()]);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** A broker who has been asked and has not confirmed for 90 days: their listings come off the site until they do. */
    private function hideUnconfirmed(): void
    {
        $limit = now()->subDays(90);
        $hosts = Host::where('permission_status', 'agreed')->where('permission_at', '<=', $limit)->whereNotNull('availability_asked_at')
            ->where(fn (Builder $q) => $q->whereNull('availability_confirmed_at')->orWhere('availability_confirmed_at', '<=', $limit))->get();
        foreach ($hosts as $host) {
            $islands = $host->islands()->where('status', 'live')->get();
            $islands->each(fn ($island) => $island->update(['status' => 'paused']));
            if ($islands->isNotEmpty()) {
                $this->info("{$host->display_name}: {$islands->count()} unconfirmed listing(s) hidden.");
            }
        }
    }

    /** Mondays: one email to the site's address listing deals nobody has touched for a week. */
    private function remindDeals(BrokerMail $mail): void
    {
        $to = app(SiteSettings::class)->contact_email;
        $quiet = Deal::with('island')->whereNotIn('stage', ['closed', 'lost'])->where('updated_at', '<=', now()->subDays(7))->limit(50)->get();
        if (! $to || $quiet->isEmpty() || ! now()->isMonday()) {
            return;
        }
        Mail::raw("These deals have had no change for a week:\n\n".$quiet->map(fn (Deal $d) => '- '.$d->buyer_name.' | '.($d->island?->getTranslation('title', 'en') ?? 'no island').' | '.(Deal::STAGES[$d->stage] ?? $d->stage))->implode("\n"),
            fn ($message) => $message->to($to)->subject($quiet->count().' deal(s) need a follow-up'));
    }

    private function send(BrokerMail $mail, string $use, string $stamp, Builder $hosts): void
    {
        if (! $template = $mail->template($use)) {
            return;
        }
        $sent = 0;
        foreach ($hosts->with('user')->limit(20)->get() as $host) {
            try {
                if ($mail->sendTemplate($host, $template)) {
                    $host->update([$stamp => now()]);
                    $sent++;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $this->info("{$use}: {$sent} sent.");
    }
}
