<?php

namespace App\Jobs;

use App\Actions\Islands\ImportPack;
use App\Models\Island;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Adds one island's pictures from an unpacked pack. Running it again does nothing, so a retry cannot double them. */
class AttachPackPhotosJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 80;

    /** @param array<int, string> $names */
    public function __construct(public int $islandId, public string $folder, public array $names) {}

    public function handle(ImportPack $pack): void
    {
        $island = Island::with('media')->find($this->islandId);
        if ($island && $island->getMedia('photos')->isEmpty()) {
            $pack->attach($island, $this->folder, $this->names);
        }
    }
}
