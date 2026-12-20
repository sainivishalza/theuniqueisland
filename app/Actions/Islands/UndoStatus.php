<?php

namespace App\Actions\Islands;

use App\Models\Island;
use Illuminate\Support\Facades\Cache;

/** Remembers, per staff member for one day, what the last publish or hide changed, so it can be put back. */
class UndoStatus
{
    /** @param iterable<int, Island> $islands before they are changed */
    public function remember(iterable $islands): void
    {
        $before = [];
        foreach ($islands as $island) {
            $before[$island->id] = $island->status;
        }
        if ($before) {
            Cache::put($this->key(), $before, now()->addDay());
        }
    }

    public function count(): int
    {
        return count(Cache::get($this->key(), []));
    }

    public function undo(): int
    {
        $before = Cache::pull($this->key(), []);
        $islands = Island::whereIn('id', array_keys($before))->get();
        $islands->each(fn (Island $island) => $island->update(['status' => $before[$island->id]]));

        return $islands->count();
    }

    private function key(): string
    {
        return 'undo-status:'.auth()->id();
    }
}
