<?php

namespace App\Jobs;

use App\Models\Island;
use App\Support\Integrations;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/** Posts an island that just went live to the Telegram channel, once, when Telegram alerts are switched on. */
class AnnounceNewIsland implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $islandId) {}

    public function handle(Integrations $integrations): void
    {
        $island = Island::live()->where('is_private', false)->where('is_demo', false)->with('country')->find($this->islandId);
        if (! $island || ! Cache::add('announced.'.$island->id, true, now()->addYear())) {
            return;
        }
        if ($problem = $integrations->announceOnTelegram($island)) {
            Cache::forget('announced.'.$island->id);
            if ($problem !== 'Telegram alerts are off.') {
                report(new \RuntimeException('Telegram announcement failed: '.$problem));
            }
        }
    }
}
