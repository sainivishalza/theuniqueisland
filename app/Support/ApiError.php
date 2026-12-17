<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** One error shape for the whole API: {"error": {"code", "message", "details"?}}. */
class ApiError
{
    public static function from(Throwable $e): ?JsonResponse
    {
        [$status, $code, $message, $details] = match (true) {
            $e instanceof ValidationException => [422, 'validation_failed', 'The given data was invalid.', $e->errors()],
            $e instanceof AuthenticationException => [401, 'unauthenticated', 'Authentication is required.', null],
            $e instanceof AuthorizationException => [403, 'forbidden', $e->getMessage() ?: 'This action is not allowed.', null],
            $e instanceof ModelNotFoundException => [404, 'not_found', 'Resource not found.', null],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), self::codeFor($e->getStatusCode()), $e->getMessage() ?: self::codeFor($e->getStatusCode()), null],
            default => [null, null, null, null],
        };

        if ($status === null) {
            return null; // real server errors keep Laravel's handling (and logging)
        }

        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return response()->json(['error' => array_filter(['code' => $code, 'message' => $message, 'details' => $details])], $status, $headers);
    }

    private static function codeFor(int $status): string
    {
        return match ($status) {
            401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed',
            409 => 'conflict', 422 => 'validation_failed', 429 => 'too_many_requests', default => 'http_error',
        };
    }
}
