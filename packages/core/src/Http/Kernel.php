<?php

namespace Pkp\Core\Http;

use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Pkp\Core\Exceptions\ErrorPage;
use Pkp\Core\Http\Api\ProblemDetails;
use Pkp\Core\Http\Middleware\AdmitReaders;
use Pkp\Core\Http\Middleware\AuthenticateSession;
use Pkp\Core\Http\Middleware\EnsurePluginIsActive;
use Pkp\Core\Http\Middleware\LimitRequests;
use Pkp\Core\Http\Middleware\PreferCustomPage;
use Pkp\Core\Http\Middleware\RequireContent;
use Pkp\Core\Http\Middleware\RequireHttps;
use Pkp\Core\Http\Middleware\RequireInstallation;
use Pkp\Core\Http\Middleware\RequireValidQuery;
use Pkp\Core\Http\Middleware\ResolveContext;
use Pkp\Core\Http\Middleware\RewriteUrl;
use Pkp\Core\Http\Middleware\SetLocale;
use Pkp\Core\Http\Middleware\UseTheme;
use Pkp\Core\Support\TrustedHosts;
use Throwable;

/**
 * The middleware of every application and what its errors look like. For its
 * bootstrap/app.php, where it can add its own.
 */
final class Kernel
{
    public static function middleware(Middleware $middleware): void
    {
        // After the middleware for proxies, which finds out the host that was asked for.
        $middleware->append([RequireInstallation::class, RequireHttps::class, RewriteUrl::class]);
        $middleware->trustHosts(at: TrustedHosts::patterns(...), subdomains: false);
        $middleware->statefulApi();
        $middleware->encryptCookies(except: [SetLocale::COOKIE]);
        $middleware->alias([
            'plugin' => EnsurePluginIsActive::class,
            'readers' => AdmitReaders::class,
            'content' => RequireContent::class,
            'custom' => PreferCustomPage::class,
            'throttle' => LimitRequests::class,
        ]);

        // Say on a route that it needs no permission: everybody, or everybody for their own things.
        $middleware->group('public', []);
        $middleware->group('own', []);

        // Before anything asks who is there.
        $middleware->web(append: [AuthenticateSession::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, AuthenticateSession::class);
        $middleware->redirectGuestsTo(fn (Request $request) => ($context = $request->route('context')) === null
            ? route('site.login')
            : route('context.login', $context));

        // Mail programs send this without having opened a page. The token in the address is the proof.
        $middleware->preventRequestForgery(except: ['*/unsubscribe']);

        // The context has to be known before anything asks for permissions or plugins.
        $middleware->web(append: [ResolveContext::class, SetLocale::class, UseTheme::class]);
        $middleware->api(prepend: [RequireValidQuery::class], append: [ResolveContext::class, SetLocale::class]);
        $middleware->appendToPriorityList(SubstituteBindings::class, ResolveContext::class);
        $middleware->appendToPriorityList(ResolveContext::class, SetLocale::class);
    }

    public static function exceptions(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => ProblemDetails::isFor($request) || $request->expectsJson(),
        );
        $exceptions->render(
            fn (Throwable $exception, Request $request) => ProblemDetails::isFor($request)
                ? ProblemDetails::from($exception)
                : ErrorPage::render($exception, $request),
        );
    }
}
