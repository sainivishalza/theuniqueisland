<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;

/** Optional partner key: X-API-Key unlocks that key's own rate limit. A wrong key is rejected, not ignored. */
class ApiKeyAuth
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->header('X-API-Key');

        if ($plain !== null) {
            $key = ApiKey::findByPlaintext($plain);
            abort_unless($key, 401, 'Invalid or inactive API key.');

            if (! $key->last_used_at || $key->last_used_at->lt(now()->subMinute())) {
                $key->forceFill(['last_used_at' => now()])->saveQuietly();
            }
            $request->attributes->set('api_key', $key);
        }

        return $next($request);
    }
}
