<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** Empties the guest page cache. (Flushes the dedicated cache store, so everything cached for guests is rebuilt.) */
class PageCache
{
    public static function flush(): void
    {
        Cache::store(config('responsecache.cache.store'))->flush();
    }
}
