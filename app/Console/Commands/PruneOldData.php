<?php

namespace App\Console\Commands;

use App\Models\Enquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Shortlist;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

#[Signature('data:prune')]
#[Description('Delete personal data that is past its retention period (old enquiries, never-confirmed newsletter signups, old failed jobs)')]
class PruneOldData extends Command
{
    public function handle(): int
    {
        // Unpacked island packs are only needed while their photos are being added.
        foreach (glob(storage_path('app/private/imports/pack-*'), GLOB_ONLYDIR) ?: [] as $folder) {
            if (filemtime($folder) < now()->subDays(3)->getTimestamp()) {
                File::deleteDirectory($folder);
            }
        }

        $config = config('marketplace.retention');

        // Enquiries (and their replies, by cascade). Unsubscribed newsletter addresses are KEPT on purpose: they are the "do not mail" list.
        $enquiries = Enquiry::where('created_at', '<', now()->subMonths($config['enquiries_months']))->delete();

        // Someone who typed an address but never clicked the confirmation link was never subscribed.
        $unconfirmed = NewsletterSubscriber::whereNull('confirmed_at')->whereNull('unsubscribed_at')->where('created_at', '<', now()->subDays($config['unconfirmed_newsletter_days']))->delete();

        // Daily view counts older than 400 days are no longer shown.
        DB::table('island_view_days')->where('day', '<', now()->subDays(400)->toDateString())->delete();

        // Shared comparison links are not meant to live forever.
        $shortlists = Shortlist::where('created_at', '<', now()->subYear())->delete();

        $failed = DB::table('failed_jobs')->where('failed_at', '<', now()->subDays($config['failed_jobs_days']))->delete();

        $this->info("Deleted {$enquiries} old enquiries, {$unconfirmed} unconfirmed signups, {$failed} old failed jobs, {$shortlists} old shared shortlists.");

        return self::SUCCESS;
    }
}
