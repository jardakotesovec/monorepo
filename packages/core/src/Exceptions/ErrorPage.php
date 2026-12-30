<?php

namespace Pkp\Core\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Themes;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * What people see when a page cannot be shown.
 *
 * An address that is wrong or not for them gets a page with the menus of the
 * context. If the application itself is in trouble, it is a page that needs
 * neither the database nor the theme.
 */
final class ErrorPage
{
    /** Those with a text of their own. */
    private const array KNOWN = [403, 404, 410, 419, 429, 500, 503];

    public static function render(Throwable $exception, Request $request): ?Response
    {
        if ($request->expectsJson()
            || $exception instanceof HttpResponseException
            || $exception instanceof AuthenticationException
            || $exception instanceof ValidationException) {
            return null;
        }

        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

        // Developers see where it happened.
        if ($status === 500 && config('app.debug')) {
            return null;
        }

        // The host is neither that of APP_URL nor in TRUSTED_HOSTS, so no address may be made from it.
        if ($exception->getPrevious() instanceof SuspiciousOperationException) {
            URL::forceRootUrl(config('app.url'));
            app(Themes::class)->applyRootViews();

            return response()->view('errors.trouble', ['title' => __('site.error.host.title'), 'message' => __('site.error.host.message')], $status);
        }

        if ($status < 500) {
            try {
                app(Themes::class)->apply();

                return response()->view('errors.page', [
                    ...self::texts($status, $exception),
                    'homeUrl' => url(app(CurrentContext::class)->get()->path ?? '/'),
                ], $status, $headers);
            } catch (Throwable $next) {
                report($next);
                $status = 500;
            }
        }

        try {
            app(Themes::class)->applyRootViews();

            return response()->view('errors.trouble', self::texts($status, null), $status, $headers);
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array{status: int, title: string, message: string} */
    private static function texts(int $status, ?Throwable $exception): array
    {
        $known = in_array($status, self::KNOWN, true) ? $status : ($status < 500 ? 404 : 500);
        // What abort() was told is for people. Texts of the framework are not.
        $message = $exception instanceof HttpExceptionInterface && $exception->getPrevious() === null ? $exception->getMessage() : '';

        return [
            'status' => $status,
            'title' => __($known === 403 ? 'common.error' : "site.error.$known.title"),
            'message' => match (true) {
                $status !== 404 && $message !== '' => $message,
                $known === 403 => __('user.authorization.roleBasedAccessDenied'),
                default => __("site.error.$known.message"),
            },
        ];
    }
}
