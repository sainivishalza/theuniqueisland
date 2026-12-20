<?php

namespace App\Console\Commands;

use App\Actions\Mail\BrokerMail;
use App\Models\Host;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/** Reminds brokers who have not answered after 5 days (once), and asks brokers who agreed, monthly, whether their islands are still available. */
class ChaseBrokers extends Command
{
    protected $signature = 'brokers:chase';

    protected $description = 'Send broker follow-ups and monthly availability checks';

    public function handle(BrokerMail $mail): int
    {
        $this->send($mail, 'followup', 'followed_up_at', Host::where('permission_status', 'sent')->whereNull('followed_up_at')->where('contacted_at', '<=', now()->subDays(5)));

        $due = now()->subDays(30);
        $this->send($mail, 'monthly', 'availability_asked_at', Host::where('permission_status', 'agreed')->where('permission_at', '<=', $due)
            ->where(fn (Builder $q) => $q->whereNull('availability_asked_at')->orWhere('availability_asked_at', '<=', $due))
            ->where(fn (Builder $q) => $q->whereNull('availability_confirmed_at')->orWhere('availability_confirmed_at', '<=', $due)));

        return self::SUCCESS;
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
