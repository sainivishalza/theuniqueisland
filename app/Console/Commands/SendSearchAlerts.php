<?php

namespace App\Console\Commands;

use App\Actions\Islands\SearchIslands;
use App\Models\SavedSearch;
use App\Notifications\NewIslandMatches;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('searches:alert')]
#[Description('Email users about islands published since their saved search was last alerted')]
class SendSearchAlerts extends Command
{
    public function handle(SearchIslands $search): int
    {
        $sent = 0;

        SavedSearch::where('email_alerts', true)->where('alert_frequency', 'daily')->with('user')->each(function (SavedSearch $saved) use ($search, &$sent) {
            $since = $saved->last_alerted_at ?? $saved->created_at;
            $matches = $search->query($saved->filters)->where('published_at', '>', $since)->limit(10)->get();

            if ($matches->isNotEmpty()) {
                $saved->user->notify(new NewIslandMatches($saved, $matches));
                $sent++;
            }

            $saved->update(['last_alerted_at' => now()]);
        });

        $this->info("Alerts sent: {$sent}");

        return self::SUCCESS;
    }
}
