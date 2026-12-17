<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\FailedJobsDigest as FailedJobsDigestNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

#[Signature('queue:failed-digest')]
#[Description('Email the admins a summary when queued jobs (emails, notifications) failed in the last 24 hours')]
class FailedJobsDigest extends Command
{
    public function handle(): int
    {
        $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay());
        $count = (clone $failed)->count();

        if ($count === 0) {
            $this->info('No failed jobs in the last 24 hours.');

            return self::SUCCESS;
        }

        // Group by job class so the email says WHAT is failing, never the job's payload (it may hold personal data).
        $summary = (clone $failed)->pluck('payload')->map(fn ($p) => json_decode($p, true)['displayName'] ?? 'unknown job')->countBy()->sortDesc()->all();
        $admins = User::role(['super_admin', 'admin'])->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new FailedJobsDigestNotification($count, $summary));
        }

        $this->warn("{$count} failed job(s); digest sent to {$admins->count()} admin(s).");

        return self::SUCCESS;
    }
}
