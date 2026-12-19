<?php

namespace App\Jobs;

use App\Actions\Islands\ImportPack;
use App\Support\IslandImporter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/** Imports an uploaded pack in the background, then leaves a row-by-row report beside it and removes the ZIP. */
class ImportIslandPackJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public function __construct(public string $zip, public ?int $hostId, public ?string $agreedOn = null, public ?string $csv = null) {}

    public function handle(ImportPack $pack): void
    {
        $folder = storage_path('app/private/imports/pack-'.pathinfo($this->zip, PATHINFO_FILENAME));
        // The unpacked folder stays until the photo jobs have used it; the nightly clean-up removes it.
        try {
            $pack->unzip(Storage::disk('local')->path($this->zip), $folder, $this->csv ? Storage::disk('local')->path($this->csv) : null);
            $report = $pack->run($folder, true, $this->hostId, $this->agreedOn, true);
            Storage::disk('local')->put('imports/reports/pack-'.now()->format('Ymd-His').'.csv', IslandImporter::reportCsv($report['rows']).implode("\n", $pack->warnings));
        } finally {
            Storage::disk('local')->delete(array_filter([$this->zip, $this->csv]));
        }
    }
}
