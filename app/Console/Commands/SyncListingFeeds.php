<?php

namespace App\Console\Commands;

use App\Actions\Hosts\SyncListingFeed;
use App\Models\Host;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class SyncListingFeeds extends Command
{
    protected $signature = 'feeds:sync';

    protected $description = 'Read each broker\'s own list of islands and update their listings';

    public function handle(SyncListingFeed $sync): int
    {
        foreach (Host::whereNotNull('feed_url')->where('permission_status', 'agreed')->get() as $host) {
            try {
                $r = $sync($host);
                $note = "{$r['created']} new, {$r['updated']} updated, {$r['skipped']} skipped";
            } catch (Throwable $e) {
                report($e);
                $note = Str::limit($e->getMessage(), 250, '');
            }
            $host->forceFill(['feed_checked_at' => now(), 'feed_note' => $note])->save();
        }

        return self::SUCCESS;
    }
}
