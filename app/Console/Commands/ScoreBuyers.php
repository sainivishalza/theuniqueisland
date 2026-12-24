<?php

namespace App\Console\Commands;

use App\Models\Deal;
use App\Support\BuyerScore;
use Illuminate\Console\Command;

/** Scores every open deal from what the buyer wrote, so the most serious buyers sort first in Admin, Deals. */
class ScoreBuyers extends Command
{
    protected $signature = 'buyers:score';

    protected $description = 'Score open deals by budget, proof of funds, financing and timeline the buyer stated';

    public function handle(BuyerScore $score): int
    {
        $done = 0;
        Deal::whereNotIn('stage', ['closed', 'lost'])->chunkById(200, function ($deals) use ($score, &$done) {
            foreach ($deals as $deal) {
                $score->refresh($deal);
                $done++;
            }
        });
        $this->info("{$done} deal(s) scored.");

        return self::SUCCESS;
    }
}
