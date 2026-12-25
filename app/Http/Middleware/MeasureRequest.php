<?php

namespace App\Http\Middleware;

use App\Support\SlowLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Writes down pages that took longer than the limit set in System, Panels, so slow pages can be found and fixed. Only the path is kept. */
class MeasureRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);
        SlowLog::page($request->path(), (int) round((microtime(true) - $start) * 1000));

        return $response;
    }
}
