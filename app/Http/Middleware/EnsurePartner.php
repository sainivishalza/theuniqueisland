<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Lets only a published partner firm that the owner invited into /partner. */
class EnsurePartner
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->hasRole('partner') && $user->provider()->where('is_published', true)->exists(), 403, 'A partner firm account is required.');

        return $next($request);
    }
}
