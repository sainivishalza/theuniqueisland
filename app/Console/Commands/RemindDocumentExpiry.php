<?php

namespace App\Console\Commands;

use App\Models\Island;
use App\Notifications\DocumentsExpiring;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('documents:remind')]
#[Description('Email hosts whose lease or permit date ends within 30 days (once per period)')]
class RemindDocumentExpiry extends Command
{
    /** Days before the end date that the reminder goes out. */
    public const DAYS_AHEAD = 30;

    public function handle(): int
    {
        $sent = 0;

        Island::query()->whereIn('status', ['live', 'paused', 'pending'])->whereNotNull('documents_expire_on')
            ->whereDate('documents_expire_on', '<=', now()->addDays(self::DAYS_AHEAD))
            ->where(fn ($q) => $q->whereNull('documents_reminder_sent_at')->orWhere('documents_reminder_sent_at', '<', now()->subDays(self::DAYS_AHEAD + 1)))
            ->with('host.user')->chunkById(200, function ($islands) use (&$sent) {
                foreach ($islands as $island) {
                    $island->host?->user?->notify(new DocumentsExpiring($island));
                    $island->forceFill(['documents_reminder_sent_at' => now()])->saveQuietly();
                    $sent++;
                }
            });

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
