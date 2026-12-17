<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Lets only approved hosts into /host. Applicants and ordinary users are sent to the application page. */
class EnsureHost
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->user()?->host;

        if (! $host || $host->status !== 'approved' || ! $request->user()->hasRole('host')) {
            abort_if($request->expectsJson() || $request->is('api/*'), 403, 'An approved host account is required.');

            return redirect()->route('host.become');
        }

        return $next($request);
    }
}
