<?php

namespace App\Jobs;

use App\Models\Island;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/** Tells Bing, Yandex and the other IndexNow engines that a listing is new. Only the page address is sent. */
class PingIndexNow implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $islandId) {}

    public static function key(): string
    {
        return substr(hash_hmac('sha256', 'indexnow', (string) config('app.key')), 0, 32);
    }

    public function handle(): void
    {
        $island = Island::live()->where('is_private', false)->find($this->islandId);
        if (! $island) {
            return;
        }
        Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
            'host' => parse_url((string) config('app.url'), PHP_URL_HOST), 'key' => self::key(), 'keyLocation' => route('indexnow.key'),
            'urlList' => [route('islands.show', $island->slug)],
        ])->throw();
    }
}
