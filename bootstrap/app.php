<?php

use App\Actions\Islands\IllegalStatusChange;
use App\Actions\Plans\PlanLimitReached;
use App\Actions\Reviews\ReviewEligibility;
use App\Actions\Reviews\ReviewNotAllowed;
use App\Http\Middleware\ApiCacheHeaders;
use App\Http\Middleware\ApiKeyAuth;
use App\Http\Middleware\CaptureLeadSource;
use App\Http\Middleware\DecoyForCopiers;
use App\Http\Middleware\EnsureHost;
use App\Http\Middleware\EnsurePartner;
use App\Http\Middleware\LookOnlyWhileImpersonating;
use App\Http\Middleware\MeasureRequest;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Models\Redirect;
use App\Support\ApiError;
use App\Support\ErrorLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', LookOnlyWhileImpersonating::class);
        $middleware->web(append: [SetLocale::class, CaptureLeadSource::class, MeasureRequest::class]);
        $middleware->encryptCookies(except: ['hv']); // the headline test's a or b, set in the browser
        $middleware->append(SecurityHeaders::class);
        $middleware->append(DecoyForCopiers::class);
        // The partner key must be resolved before throttling so the limiter can use the key's own limit.
        $middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: ApiKeyAuth::class);

        $middleware->alias([
            'host' => EnsureHost::class,
            'partner' => EnsurePartner::class,
            'role' => RoleMiddleware::class,
            'api.key' => ApiKeyAuth::class,
            'api.cache' => ApiCacheHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $e) {
            ErrorLog::record($e);
            ErrorLog::alert($e);
        });
        // A private link (broker page, buyer page, calendar feed) that has expired or was cut short in an email.
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return response()->view('errors.brand', ['code' => 403, 'title' => 'This link has expired', 'message' => 'Private links stop working after a while, or when they are copied only in part. Please ask our team to send you a new one: reply to our last email or use the contact page.'], 403);
        });
        // Admin-managed redirects: a 404 on a known old path sends visitors to the new URL.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || ! $request->isMethod('GET')) {
                return null;
            }

            $redirect = Redirect::where('from_path', '/'.ltrim($request->path(), '/'))->first();

            return $redirect ? redirect($redirect->to_url, $redirect->status_code) : null;
        });

        // Domain rules never pick HTTP statuses; this is the one place they are translated (website and API alike).
        $exceptions->map(fn (PlanLimitReached $e) => new HttpException(403, $e->getMessage()));
        $exceptions->map(fn (IllegalStatusChange $e) => new HttpException(409, $e->getMessage()));
        $exceptions->map(fn (ReviewNotAllowed $e) => new HttpException($e->reason === ReviewEligibility::AlreadyReviewed ? 409 : 403, $e->getMessage()));

        $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*') ? ApiError::from($e) : null);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
