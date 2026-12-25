<?php

namespace App\Jobs;

use App\Models\Island;
use App\Support\BrowserPush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/** Tells the browsers that asked for it about an island that just went live, once per island. */
class PushNewIsland implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $islandId) {}

    public function handle(BrowserPush $push): void
    {
        $island = Island::live()->where('is_private', false)->where('is_demo', false)->with('country')->find($this->islandId);
        if (! $island || ! $push->ready() || ! Cache::add('pushed.'.$island->id, true, now()->addYear())) {
            return;
        }
        $push->announce($island);
    }
}
