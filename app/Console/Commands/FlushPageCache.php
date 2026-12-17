<?php

namespace App\Console\Commands;

use App\Support\PageCache;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:flush-page-cache')]
#[Description('Empty the guest page cache (use after deploying or editing content outside the admin)')]
class FlushPageCache extends Command
{
    public function handle(): int
    {
        PageCache::flush();
        $this->info('Guest page cache emptied.');

        return self::SUCCESS;
    }
}
