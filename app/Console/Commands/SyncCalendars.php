<?php

namespace App\Console\Commands;

use App\Models\IslandCalendarFeed;
use App\Support\CalendarImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('calendar:sync')]
#[Description('Refresh booked dates from the iCal links hosts added')]
class SyncCalendars extends Command
{
    public function handle(CalendarImporter $importer): int
    {
        $count = 0;
        IslandCalendarFeed::whereHas('island', fn ($q) => $q->whereIn('status', ['live', 'paused', 'pending']))->each(function (IslandCalendarFeed $feed) use ($importer, &$count) {
            $importer->sync($feed);
            $count++;
        });

        $this->info("Calendars checked: {$count}");

        return self::SUCCESS;
    }
}
