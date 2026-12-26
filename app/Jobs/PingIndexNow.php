<?php

namespace App\Jobs;

use App\Models\Island;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;

/** Tells Bing, Yandex and the other IndexNow engines that a page is new or changed. Only the page address is sent. */
class PingIndexNow implements ShouldQueue
{
    use Queueable;

    /** A declared default, so jobs queued before this property existed still run. */
    public ?string $address = null;

    public function __construct(public int $islandId = 0) {}

    public static function page(string $address): self
    {
        $job = new self;
        $job->address = $address;

        return $job;
    }

    public static function key(): string
    {
        return substr(hash_hmac('sha256', 'indexnow', (string) config('app.key')), 0, 32);
    }

    public function handle(): void
    {
        $address = $this->address;
        if ($address === null) {
            $island = Island::live()->where('is_private', false)->find($this->islandId);
            $address = $island ? route('islands.show', $island->slug) : null;
        }
        if ($address === null) {
            return;
        }
        Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
            'host' => parse_url((string) config('app.url'), PHP_URL_HOST), 'key' => self::key(), 'keyLocation' => route('indexnow.key'),
            'urlList' => [$address],
        ])->throw();
    }
}
