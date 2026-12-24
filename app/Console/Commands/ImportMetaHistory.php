<?php

namespace App\Console\Commands;

use App\Support\Channels\Meta;
use Illuminate\Console\Command;

class ImportMetaHistory extends Command
{
    protected $signature = 'meta:import {--pages=40 : Pages of 25 chats to read per channel}';

    protected $description = 'Copy existing Messenger and Instagram chats into Admin, Inbox. Sends nothing.';

    public function handle(Meta $meta): int
    {
        $result = $meta->importHistory((int) $this->option('pages'));
        $this->info("{$result['messages']} message(s) from {$result['conversations']} chat(s) imported.");
        foreach ($result['problems'] as $problem) {
            $this->warn($problem);
        }

        return $result['problems'] ? self::FAILURE : self::SUCCESS;
    }
}
