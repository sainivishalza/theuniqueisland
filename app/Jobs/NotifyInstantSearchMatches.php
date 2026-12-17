<?php

namespace App\Jobs;

use App\Actions\Islands\SearchIslands;
use App\Models\Island;
use App\Models\SavedSearch;
use App\Notifications\NewIslandMatches;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * When a listing goes live, emails the owners of saved searches set to "instant" whose filters it matches.
 * The daily `searches:alert` command handles the others, so nobody is mailed twice about the same island.
 */
class NotifyInstantSearchMatches implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $islandId) {}

    public function handle(SearchIslands $search): void
    {
        $island = Island::live()->find($this->islandId);

        if (! $island) {
            return;
        }

        SavedSearch::where('email_alerts', true)->where('alert_frequency', 'instant')->with('user')->each(function (SavedSearch $saved) use ($search, $island) {
            if ($search->query($saved->filters)->whereKey($island->id)->exists()) {
                $saved->user->notify(new NewIslandMatches($saved, collect([$island])));
            }
        });
    }
}
