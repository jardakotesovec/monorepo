<?php

namespace Pkp\Core\Http\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Exceptions\StateConflict;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Every error of the API has the format of RFC 9457. */
final class ProblemDetails
{
    /**
     * People open the links to files in the browser. They get the page for signing
     * in, or one that says what is wrong.
     */
    public static function isFor(Request $request): bool
    {
        return $request->is('api/*')
            && ! ($request->isMethod('GET') && $request->prefers(['application/json', 'text/html']) === 'text/html');
    }

    public static function from(Throwable $exception): JsonResponse
    {
        [$status, $code, $detail, $extra] = match (true) {
            $exception instanceof ValidationException => [$exception->status, 'validation_failed', $exception->getMessage(), ['errors' => $exception->errors()]],
            $exception instanceof AuthenticationException, self::isForUsers($exception) => [401, 'unauthenticated', __('user.authorization.loginRequired'), []],
            $exception instanceof StateConflict => [409, $exception->reason, $exception->getMessage(), []],
            $exception instanceof HttpExceptionInterface => [
                $exception->getStatusCode(),
                Str::snake(Response::$statusTexts[$exception->getStatusCode()] ?? 'error'),
                self::explain($exception),
                [],
            ],
            default => [500, 'server_error', config('app.debug') ? $exception->getMessage() : null, []],
        };

        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

        return new JsonResponse(array_filter([
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$status] ?? 'Error',
            'status' => $status,
            'code' => $code,
            'detail' => $detail,
            ...$extra,
        ], fn ($value) => $value !== null && $value !== ''), $status, [...$headers, 'Content-Type' => 'application/problem+json']);
    }

    /** Somebody who is not signed in was refused by a policy. */
    private static function isForUsers(Throwable $exception): bool
    {
        return $exception instanceof AccessDeniedHttpException && $exception->getPrevious() instanceof AuthorizationException && Auth::guest();
    }

    /** What Laravel says itself is in English, or about models: "No query results for model [App\Models\...]". */
    private static function explain(HttpExceptionInterface $exception): string
    {
        if ($exception instanceof PostTooLargeException) {
            return __('api.413.postTooLarge', ['maxSize' => ini_get('post_max_size')]);
        }

        return match ($exception->getStatusCode()) {
            404 => __('api.404.resourceNotFound'),
            403 => in_array($exception->getMessage(), ['', 'This action is unauthorized.'], true)
                ? __('api.403.unauthorized')
                : $exception->getMessage(),
            429 => __('api.429.tooManyRequests', ['seconds' => $exception->getHeaders()['Retry-After'] ?? 60]),
            default => $exception->getMessage(),
        };
    }
}
